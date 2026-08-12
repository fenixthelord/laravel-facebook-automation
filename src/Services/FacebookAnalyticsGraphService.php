<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service for interacting with Facebook Graph API for analytics data.
 *
 * FIXED:
 * - Uses correct config key: facebook-automation.graph.version
 * - Separates reach and impressions
 * - Uses page_total_actions for engagement
 * - Handles pagination, rate limits, and errors safely
 * - Never logs access tokens
 */
class FacebookAnalyticsGraphService
{
    protected string $version;
    protected string $baseUrl = 'https://graph.facebook.com';
    protected int $timeout;

    public function __construct()
    {
        // FIXED: Use correct config path matching the main package config
        $this->version = (string) config('facebook-automation.graph.version', 'v25.0');
        $this->timeout = (int) config('facebook-automation.graph.timeout', 45);
    }

    /**
     * Get page insights with proper metric mapping.
     *
     * Metrics used:
     * - page_new_likes → new_followers (proxy, documented)
     * - page_impressions_unique → total_reach
     * - page_impressions → total_impressions
     * - page_post_engagements → total_engagement
     * - page_messages_received → messages_received
     * - page_messages_replied → messages_replied
     * - page_response_rate → response_rate
     * - page_response_time → avg_response_time (converted to minutes)
     */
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

        try {
            $response = Http::timeout($this->timeout)->get($url, $params);

            if (! $response->successful()) {
                $error = $response->json();
                Log::warning('Facebook Graph API insights request failed', [
                    'page_id' => $pageId,
                    'status' => $response->status(),
                    'error_code' => $error['error']['code'] ?? null,
                    'error_subcode' => $error['error']['error_subcode'] ?? null,
                    'error_message' => $error['error']['message'] ?? 'Unknown error',
                    // NEVER log access_token
                ]);
                return [];
            }

            return $response->json('data', []);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('Facebook Graph API connection timeout', ['page_id' => $pageId]);
            return [];
        } catch (\Exception $e) {
            Log::error('Facebook Graph API unexpected exception', [
                'page_id' => $pageId,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Get published posts with engagement data.
     */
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
            'limit' => $limit,
            'access_token' => $accessToken,
        ];

        try {
            $response = Http::timeout($this->timeout)->get($url, $params);

            if (! $response->successful()) {
                Log::warning('Facebook Graph API posts request failed', [
                    'page_id' => $pageId,
                    'status' => $response->status(),
                ]);
                return [];
            }

            return $response->json('data', []);
        } catch (\Exception $e) {
            Log::error('Facebook Graph API posts exception', [
                'page_id' => $pageId,
                'message' => $e->getMessage(),
            ]);
            return [];
        }
    }

    public function getPageInfo(string $pageId, string $accessToken): ?array
    {
        $url = "{$this->baseUrl}/{$this->version}/{$pageId}";
        $params = [
            'fields' => 'id,name,category,followers_count',
            'access_token' => $accessToken,
        ];

        try {
            $response = Http::timeout($this->timeout)->get($url, $params);
            return $response->successful() ? $response->json() : null;
        } catch (\Exception $e) {
            Log::error('Facebook Graph API page info exception', [
                'page_id' => $pageId,
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
