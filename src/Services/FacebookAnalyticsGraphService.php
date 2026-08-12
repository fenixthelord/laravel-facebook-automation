<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FacebookAnalyticsGraphService
{
    private string $baseUrl = 'https://graph.facebook.com';
    private string $version;
    private int $timeout;
    private int $maxPages;
    private int $maxRecords;

    public function __construct()
    {
        $this->version = (string) config('facebook-automation.graph.version', 'v25.0');
        $this->timeout = (int) config('facebook-automation.graph.timeout', 45);
        $this->maxPages = (int) config('facebook-automation.analytics.sync.posts_limit', 50);
        $this->maxRecords = $this->maxPages * 2;
    }

    public function getPageInsights(
        string $pageId,
        string $accessToken,
        string $period = 'day',
        ?string $since = null,
        ?string $until = null
    ): array {
        $metrics = [
            'page_new_likes',
            'page_impressions_unique',
            'page_impressions',
            'page_post_engagements',
            'page_messages_received',
            'page_messages_replied',
            'page_response_rate',
            'page_response_time',
        ];

        $url = "{$this->baseUrl}/{$this->version}/{$pageId}/insights";
        $params = [
            'metric' => implode(',', $metrics),
            'period' => $period,
            'access_token' => $accessToken,
        ];

        if ($since !== null) {
            $params['since'] = $since;
        }
        if ($until !== null) {
            $params['until'] = $until;
        }

        return $this->executeGraphRequest($url, $params, $pageId);
    }

    public function getPagePosts(
        string $pageId,
        string $accessToken,
        int $limit = 25
    ): array {
        $url = "{$this->baseUrl}/{$this->version}/{$pageId}/published_posts";
        $params = [
            'fields' => implode(',', [
                'id',
                'message',
                'created_time',
                'likes.summary(true)',
                'reactions.summary(true)',
                'comments.summary(true)',
                'shares',
                'insights.metric(post_impressions,post_impressions_unique,post_reach,post_engagements,post_clicks)',
            ]),
            'limit' => min($limit, 100),
            'access_token' => $accessToken,
        ];

        return $this->executePaginatedRequest($url, $params, $pageId, $limit);
    }

    public function getPageInfo(string $pageId, string $accessToken): ?array
    {
        $url = "{$this->baseUrl}/{$this->version}/{$pageId}";
        $params = [
            'fields' => 'id,name,category,followers_count',
            'access_token' => $accessToken,
        ];

        $response = $this->executeGraphRequest($url, $params, $pageId);

        return $response[0] ?? null;
    }

    protected function executeGraphRequest(string $url, array $params, string $pageId): array
    {
        try {
            $response = Http::timeout($this->timeout)->get($url, $params);

            if (! $response->successful()) {
                $this->logGraphError($response, $pageId, $url);

                return [];
            }

            return $response->json('data', []);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('Facebook Graph API connection timeout', [
                'page_id' => $pageId,
                'url' => $this->sanitizeUrl($url),
            ]);

            return [];
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $status = $e->response?->status() ?? 0;

            if (in_array($status, [401, 403], true)) {
                Log::error('Facebook Graph API auth failure', [
                    'page_id' => $pageId,
                    'status' => $status,
                    'url' => $this->sanitizeUrl($url),
                ]);
            }

            if ($status === 429) {
                $retryAfter = (int) ($e->response?->header('Retry-After') ?? 60);
                Log::warning('Facebook Graph API rate limited', [
                    'page_id' => $pageId,
                    'retry_after' => $retryAfter,
                    'url' => $this->sanitizeUrl($url),
                ]);
            }

            return [];
        } catch (\Throwable $e) {
            Log::error('Facebook Graph API unexpected exception', [
                'page_id' => $pageId,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'url' => $this->sanitizeUrl($url),
            ]);

            return [];
        }
    }

    protected function executePaginatedRequest(string $url, array $params, string $pageId, int $maxRecords): array
    {
        $allData = [];
        $currentUrl = $url;
        $currentParams = $params;
        $pagesFetched = 0;
        $recordsFetched = 0;

        while ($currentUrl !== null && $pagesFetched < $this->maxPages && $recordsFetched < $this->maxRecords) {
            try {
                $response = Http::timeout($this->timeout)->get($currentUrl, $currentParams);

                if (! $response->successful()) {
                    $this->logGraphError($response, $pageId, $currentUrl);
                    break;
                }

                $data = $response->json('data', []);
                $allData = array_merge($allData, $data);
                $recordsFetched += count($data);
                $pagesFetched++;

                $next = $response->json('paging.next');
                if (empty($next) || ! is_string($next)) {
                    break;
                }

                if (! str_starts_with($next, $this->baseUrl)) {
                    Log::warning('Facebook Graph API pagination URL rejected', [
                        'page_id' => $pageId,
                        'url' => $this->sanitizeUrl($next),
                    ]);
                    break;
                }

                $currentUrl = $next;
                $currentParams = [];
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::warning('Facebook Graph API pagination connection timeout', [
                    'page_id' => $pageId,
                    'page' => $pagesFetched,
                ]);
                break;
            } catch (\Throwable $e) {
                Log::error('Facebook Graph API pagination exception', [
                    'page_id' => $pageId,
                    'page' => $pagesFetched,
                    'exception' => get_class($e),
                ]);
                break;
            }
        }

        return $allData;
    }

    protected function logGraphError(\Illuminate\Http\Client\Response $response, string $pageId, string $url): void
    {
        $status = $response->status();
        $body = $response->json() ?? [];
        $error = $body['error'] ?? [];

        $context = [
            'page_id' => $pageId,
            'status' => $status,
            'error_code' => $error['code'] ?? null,
            'error_subcode' => $error['error_subcode'] ?? null,
            'error_message' => $error['message'] ?? 'Unknown error',
            'url' => $this->sanitizeUrl($url),
        ];

        if ($status >= 500) {
            Log::error('Facebook Graph API server error', $context);
        } elseif ($status === 429) {
            Log::warning('Facebook Graph API rate limited', $context);
        } else {
            Log::warning('Facebook Graph API request failed', $context);
        }
    }

    protected function sanitizeUrl(string $url): string
    {
        return preg_replace('/([?&])(access_token|app_secret)=[^&]+/', '$1$2=***REDACTED***', $url);
    }
}