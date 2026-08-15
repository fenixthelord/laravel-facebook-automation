<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Services;

use Carbon\Carbon;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Support\Collection;

class AnalyticsAggregator
{
    public function __construct(
        protected FacebookAnalyticsGraphService $graphService,
    ) {}

    public function syncPage(FacebookAnalyticsPage $page): void
    {
        $info = $this->graphService->getPageInfo($page->page_id, $page->access_token);

        $page->update([
            'name' => $info['name'] ?? $page->name,
            'category' => $info['category'] ?? $page->category,
            'followers_count' => array_key_exists('followers_count', $info)
                ? (int) $info['followers_count']
                : $page->followers_count,
        ]);

        $this->syncPosts($page);
        $this->syncInsights($page);
    }

    protected function syncPosts(FacebookAnalyticsPage $page): void
    {
        $limit = max(1, (int) config('facebook-automation.analytics.sync.posts_limit', 50));
        $posts = $this->graphService->getPagePosts($page->page_id, $page->access_token, $limit);

        foreach ($posts as $postData) {
            if (! isset($postData['id'])) {
                continue;
            }

            $insights = collect($postData['insights']['data'] ?? [])->keyBy('name');
            $attributes = [
                'page_id' => $page->id,
                'content' => $postData['message'] ?? null,
                'published_at' => $postData['created_time'] ?? null,
                'synced_at' => now(),
                'raw_data' => SecretRedactor::value($postData),
            ];

            $this->putScalarIfPresent($attributes, 'likes_count', data_get($postData, 'likes.summary.total_count'));
            $this->putScalarIfPresent($attributes, 'reactions_count', data_get($postData, 'reactions.summary.total_count'));
            $this->putScalarIfPresent($attributes, 'comments_count', data_get($postData, 'comments.summary.total_count'));
            $this->putScalarIfPresent($attributes, 'shares_count', data_get($postData, 'shares.count'));

            $this->putMetricIfPresent($attributes, 'media_viewers_count', $insights, 'post_total_media_view_unique');
            $this->putMetricIfPresent($attributes, 'media_views_count', $insights, 'post_media_view');
            $this->putMetricIfPresent($attributes, 'meta_engagements_count', $insights, 'post_engagements');
            $this->putMetricIfPresent($attributes, 'clicks_count', $insights, 'post_clicks');
            $this->putMetricIfPresent($attributes, 'reach_count', $insights, 'post_reach');
            $this->putMetricIfPresent($attributes, 'reach_count', $insights, 'post_impressions_unique', overwrite: false);
            $this->putMetricIfPresent($attributes, 'impressions_count', $insights, 'post_impressions');

            FacebookAnalyticsPost::query()->updateOrCreate(
                ['post_id' => (string) $postData['id']],
                $attributes,
            );
        }
    }

    protected function syncInsights(FacebookAnalyticsPage $page): void
    {
        $days = max(1, min(365, (int) config('facebook-automation.analytics.sync.insights_days', 30)));
        $since = Carbon::today()->subDays($days)->format('Y-m-d');
        $until = Carbon::today()->format('Y-m-d');

        $insights = $this->graphService->getPageInsights(
            $page->page_id,
            $page->access_token,
            'day',
            $since,
            $until,
        );

        $postsByDate = $page->posts()
            ->whereNotNull('published_at')
            ->where('published_at', '>=', Carbon::today()->subDays($days))
            ->get()
            ->groupBy(fn (FacebookAnalyticsPost $post): string => $post->published_at->format('Y-m-d'))
            ->map(fn (Collection $group): int => $group->count());

        foreach ($insights as $insight) {
            if (! is_array($insight)) {
                continue;
            }

            $metricName = trim((string) ($insight['name'] ?? ''));
            $values = is_array($insight['values'] ?? null) ? $insight['values'] : [];

            foreach ($values as $value) {
                if (! is_array($value) || ! isset($value['end_time'])) {
                    continue;
                }

                $date = Carbon::parse($value['end_time'])->format('Y-m-d');
                $record = FacebookAnalyticsInsight::query()->firstOrNew([
                    'page_id' => $page->id,
                    'date' => $date,
                ]);

                $rawValue = $value['value'] ?? null;

                match ($metricName) {
                    'page_daily_follows_unique' => $record->new_followers = $this->numericInt($rawValue),
                    'page_total_media_view_unique' => $record->total_media_viewers = $this->numericInt($rawValue),
                    'page_media_view' => $record->total_media_views = $this->numericInt($rawValue),
                    'page_impressions_unique' => $record->total_reach = $this->numericInt($rawValue),
                    'page_impressions' => $record->total_impressions = $this->numericInt($rawValue),
                    'page_post_engagements' => $record->total_engagement = $this->numericInt($rawValue),
                    'page_messages_received' => $record->messages_received = $this->numericInt($rawValue),
                    'page_messages_replied' => $record->messages_replied = $this->numericInt($rawValue),
                    'page_response_rate' => $record->response_rate = $this->numericFloat($rawValue),
                    'page_response_time' => $record->avg_response_time = $this->numericFloat($rawValue) === null
                        ? null
                        : round(((float) $rawValue) / 60, 2),
                    default => null,
                };

                $record->posts_published = (int) ($postsByDate[$date] ?? 0);
                $record->save();
            }
        }
    }

    public function getDashboardStats(FacebookAnalyticsPage $page, int $days = 30): array
    {
        $days = max(1, min(365, $days));
        $since = Carbon::now()->subDays($days);
        $sinceDate = $since->format('Y-m-d');

        $posts = $page->posts()
            ->where('published_at', '>=', $since)
            ->get();

        $insights = $page->insights()
            ->where('date', '>=', $sinceDate)
            ->get();

        $postAudience = (int) $posts->sum(fn (FacebookAnalyticsPost $post): int => $post->audienceCount());
        $calculatedEngagements = (int) $posts->sum(fn (FacebookAnalyticsPost $post): int => $post->calculatedEngagements());
        $weightedEngagementRate = $postAudience > 0
            ? round(($calculatedEngagements / $postAudience) * 100, 2)
            : 0.0;

        $audienceVolume = (int) $insights->sum(fn (FacebookAnalyticsInsight $insight): int => $insight->audienceCount());
        $mediaViewersVolume = (int) $insights->sum('total_media_viewers');
        $legacyReachVolume = (int) $insights->sum('total_reach');

        $topPosts = $posts
            ->sortByDesc(fn (FacebookAnalyticsPost $post): float => $post->engagementRate())
            ->take(5)
            ->values();

        return [
            'total_posts' => $posts->count(),
            'audience_volume' => $audienceVolume,
            'total_media_viewers' => $mediaViewersVolume,
            'total_media_views' => (int) $insights->sum('total_media_views'),
            'total_reach' => $legacyReachVolume,
            'total_impressions' => (int) $insights->sum('total_impressions'),
            'total_engagement' => $calculatedEngagements,
            'meta_engagement' => (int) $insights->sum('total_engagement'),
            'avg_engagement_rate' => $weightedEngagementRate,
            'total_likes' => (int) $posts->sum('likes_count'),
            'total_comments' => (int) $posts->sum('comments_count'),
            'total_shares' => (int) $posts->sum('shares_count'),
            'total_clicks' => (int) $posts->sum('clicks_count'),
            'total_reactions' => (int) $posts->sum(fn (FacebookAnalyticsPost $post): int => $post->totalReactions()),
            'response_rate' => round((float) ($insights->avg('response_rate') ?? 0), 2),
            'avg_response_time' => round((float) ($insights->avg('avg_response_time') ?? 0), 2),
            'followers_growth' => (int) $insights->sum('new_followers'),
            'top_posts' => $topPosts,
            'daily_insights' => $insights->sortBy('date')->values(),
        ];
    }

    protected function putScalarIfPresent(array &$attributes, string $attribute, mixed $value): void
    {
        $numeric = $this->numericInt($value);

        if ($numeric !== null) {
            $attributes[$attribute] = $numeric;
        }
    }

    protected function putMetricIfPresent(
        array &$attributes,
        string $attribute,
        Collection $insights,
        string $metric,
        bool $overwrite = true,
    ): void
    {
        if (! $overwrite && array_key_exists($attribute, $attributes)) {
            return;
        }

        $metricData = $insights->get($metric);

        if (! is_array($metricData)) {
            return;
        }

        $value = data_get($metricData, 'values.0.value');
        $numeric = $this->numericInt($value);

        if ($numeric !== null) {
            $attributes[$attribute] = $numeric;
        }
    }

    protected function numericInt(mixed $value): ?int
    {
        return is_numeric($value) ? max(0, (int) $value) : null;
    }

    protected function numericFloat(mixed $value): ?float
    {
        return is_numeric($value) ? max(0.0, (float) $value) : null;
    }
}
