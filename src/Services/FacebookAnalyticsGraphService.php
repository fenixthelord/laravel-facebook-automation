<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Services;

use Fenixthelord\FacebookAutomation\Exceptions\FacebookAnalyticsGraphException;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

class FacebookAnalyticsGraphService
{
    private string $baseUrl = 'https://graph.facebook.com';

    private string $version;

    private int $timeout;

    private int $retryAttempts;

    private int $retryDelayMs;

    private int $maxPages;

    public function __construct()
    {
        $this->version = trim((string) config('facebook-automation.graph.version', 'v25.0'));
        $this->timeout = max(5, (int) config('facebook-automation.graph.timeout', 45));
        $this->retryAttempts = max(1, min(5, (int) config('facebook-automation.graph.retry_attempts', 3)));
        $this->retryDelayMs = max(0, min(5000, (int) config('facebook-automation.graph.retry_delay_ms', 250)));
        $this->maxPages = max(1, min(100, (int) config('facebook-automation.analytics.sync.max_pages', 20)));
    }

    public function getPageInsights(
        string $pageId,
        string $accessToken,
        string $period = 'day',
        ?string $since = null,
        ?string $until = null,
        ?array $metrics = null,
    ): array
    {
        $metrics ??= (array) config('facebook-automation.analytics.sync.page_metrics', [
            'page_daily_follows_unique',
            'page_total_media_view_unique',
            'page_media_view',
            'page_post_engagements',
            'page_messages_received',
            'page_messages_replied',
            'page_response_rate',
            'page_response_time',
        ]);

        $metrics = array_values(array_unique(array_filter(array_map(
            static fn (mixed $metric): string => trim((string) $metric),
            $metrics,
        ))));

        if ($metrics === []) {
            return [];
        }

        $url = $this->url("{$pageId}/insights");
        $data = [];
        $metricErrors = [];

        foreach ($metrics as $metric) {
            $params = [
                'metric' => $metric,
                'period' => $period,
                'access_token' => $accessToken,
            ];

            if ($since !== null) {
                $params['since'] = $since;
            }

            if ($until !== null) {
                $params['until'] = $until;
            }

            try {
                $payload = $this->requestJson($url, $params, $pageId);
                $metricData = $payload['data'] ?? [];

                if (is_array($metricData)) {
                    $data = array_merge($data, $metricData);
                }
            } catch (FacebookAnalyticsGraphException $exception) {
                if ($exception->httpStatus !== 400) {
                    throw $exception;
                }

                $metricErrors[] = $exception;
                Log::warning('FACEBOOK_ANALYTICS_METRIC_UNAVAILABLE', [
                    'page_id' => $pageId,
                    'metric' => $metric,
                    'status' => $exception->httpStatus,
                    'graph_code' => $exception->graphCode,
                ]);
            }
        }

        if ($data === [] && $metricErrors !== []) {
            throw $metricErrors[0];
        }

        return $data;
    }

    public function getPagePosts(string $pageId, string $accessToken, int $limit = 25): array
    {
        $limit = max(1, min(500, $limit));
        $postMetrics = array_values(array_unique(array_filter(array_map(
            static fn (mixed $metric): string => trim((string) $metric),
            (array) config('facebook-automation.analytics.sync.post_metrics', [
                'post_total_media_view_unique',
                'post_media_view',
                'post_engagements',
                'post_clicks',
            ]),
        ))));

        $fields = [
            'id',
            'message',
            'created_time',
            'likes.summary(true)',
            'reactions.summary(true)',
            'comments.summary(true)',
            'shares',
        ];

        if ($postMetrics !== []) {
            $fields[] = 'insights.metric('.implode(',', $postMetrics).')';
        }

        $url = $this->url("{$pageId}/published_posts");
        $params = [
            'fields' => implode(',', $fields),
            'limit' => min(100, $limit),
            'access_token' => $accessToken,
        ];

        try {
            return $this->executePaginatedRequest($url, $params, $pageId, $limit);
        } catch (FacebookAnalyticsGraphException $exception) {
            if ($exception->httpStatus !== 400 || $postMetrics === []) {
                throw $exception;
            }

            Log::warning('FACEBOOK_ANALYTICS_POST_METRICS_UNAVAILABLE', [
                'page_id' => $pageId,
                'status' => $exception->httpStatus,
                'graph_code' => $exception->graphCode,
            ]);

            return $this->executePaginatedRequest(
                $url,
                [
                    'fields' => implode(',', array_slice($fields, 0, -1)),
                    'limit' => min(100, $limit),
                    'access_token' => $accessToken,
                ],
                $pageId,
                $limit,
            );
        }
    }

    public function getPageInfo(string $pageId, string $accessToken): array
    {
        $payload = $this->requestJson(
            $this->url($pageId),
            [
                'fields' => 'id,name,category,followers_count',
                'access_token' => $accessToken,
            ],
            $pageId,
        );

        if (! isset($payload['id'])) {
            throw new FacebookAnalyticsGraphException('Facebook Graph API returned page information without an id.');
        }

        return $payload;
    }

    protected function executePaginatedRequest(string $url, array $params, string $pageId, int $limit): array
    {
        $allData = [];
        $currentUrl = $url;
        $currentParams = $params;
        $visited = [];
        $page = 0;

        while ($page < $this->maxPages && count($allData) < $limit) {
            if (isset($visited[$currentUrl])) {
                Log::warning('FACEBOOK_ANALYTICS_PAGINATION_CYCLE_STOPPED', [
                    'page_id' => $pageId,
                    'page' => $page,
                ]);
                break;
            }

            $visited[$currentUrl] = true;
            $payload = $this->requestJson($currentUrl, $currentParams, $pageId);
            $data = $payload['data'] ?? [];

            if (! is_array($data)) {
                throw new FacebookAnalyticsGraphException('Facebook Graph API returned an invalid paginated data payload.');
            }

            foreach ($data as $row) {
                if (is_array($row)) {
                    $allData[] = $row;
                }

                if (count($allData) >= $limit) {
                    break 2;
                }
            }

            $page++;
            $next = data_get($payload, 'paging.next');

            if (! is_string($next) || trim($next) === '') {
                break;
            }

            if (! $this->isAllowedPaginationUrl($next)) {
                throw new FacebookAnalyticsGraphException('Facebook Graph API returned an unsafe pagination URL.');
            }

            $currentUrl = $next;
            $currentParams = [];
        }

        return array_slice($allData, 0, $limit);
    }

    protected function requestJson(string $url, array $params, string $pageId): array
    {
        $lastException = null;

        for ($attempt = 1; $attempt <= $this->retryAttempts; $attempt++) {
            try {
                $response = Http::acceptJson()
                    ->timeout($this->timeout)
                    ->get($url, $params);
            } catch (ConnectionException $exception) {
                $lastException = new FacebookAnalyticsGraphException(
                    'Facebook Graph API connection failed.',
                    retryable: true,
                );

                if ($attempt < $this->retryAttempts) {
                    $this->sleepBeforeRetry($attempt);
                    continue;
                }

                Log::warning('FACEBOOK_ANALYTICS_GRAPH_CONNECTION_FAILED', [
                    'page_id' => $pageId,
                    'attempts' => $attempt,
                ]);

                throw $lastException;
            } catch (Throwable $exception) {
                throw new FacebookAnalyticsGraphException(
                    SecretRedactor::exception($exception),
                    previous: $exception,
                );
            }

            if ($response->successful()) {
                return $this->decodeJson($response);
            }

            $graphException = $this->exceptionFromResponse($response);
            $lastException = $graphException;

            if ($graphException->retryable && $attempt < $this->retryAttempts) {
                $this->sleepBeforeRetry($attempt, $response);
                continue;
            }

            Log::log(
                $response->status() >= 500 ? 'error' : 'warning',
                'FACEBOOK_ANALYTICS_GRAPH_REQUEST_FAILED',
                [
                    'page_id' => $pageId,
                    'status' => $graphException->httpStatus,
                    'graph_code' => $graphException->graphCode,
                    'graph_subcode' => $graphException->graphSubcode,
                    'retryable' => $graphException->retryable,
                ],
            );

            throw $graphException;
        }

        throw $lastException ?? new FacebookAnalyticsGraphException('Facebook Graph API request failed.');
    }

    protected function decodeJson(Response $response): array
    {
        try {
            $decoded = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new FacebookAnalyticsGraphException('Facebook Graph API returned malformed JSON.', previous: $exception);
        }

        if (! is_array($decoded)) {
            throw new FacebookAnalyticsGraphException('Facebook Graph API returned a non-object JSON payload.');
        }

        return $decoded;
    }

    protected function exceptionFromResponse(Response $response): FacebookAnalyticsGraphException
    {
        $payload = [];

        try {
            $decoded = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
            $payload = is_array($decoded) ? $decoded : [];
        } catch (JsonException) {
            // Keep the public error generic when Meta returns a non-JSON error body.
        }

        $error = is_array($payload['error'] ?? null) ? $payload['error'] : [];
        $status = $response->status();
        $message = trim((string) ($error['message'] ?? 'Facebook Graph API request failed.'));
        $message = SecretRedactor::redact($message !== '' ? $message : 'Facebook Graph API request failed.');
        $retryable = $status === 429 || in_array($status, [500, 502, 503, 504], true);

        return new FacebookAnalyticsGraphException(
            $message,
            $status,
            isset($error['code']) ? (int) $error['code'] : null,
            isset($error['error_subcode']) ? (int) $error['error_subcode'] : null,
            $retryable,
        );
    }

    protected function sleepBeforeRetry(int $attempt, ?Response $response = null): void
    {
        $retryAfterSeconds = $response ? (int) $response->header('Retry-After', 0) : 0;
        $retryAfterMs = max(0, min(5000, $retryAfterSeconds * 1000));
        $delayMs = $retryAfterMs > 0
            ? $retryAfterMs
            : min(5000, $this->retryDelayMs * max(1, $attempt));

        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }
    }

    protected function isAllowedPaginationUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && strtolower((string) ($parts['host'] ?? '')) === 'graph.facebook.com';
    }

    protected function url(string $path): string
    {
        return $this->baseUrl.'/'.trim($this->version, '/').'/'.ltrim($path, '/');
    }
}
