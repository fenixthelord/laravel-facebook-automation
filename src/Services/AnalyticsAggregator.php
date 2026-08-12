<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Carbon\Carbon;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost;
use Illuminate\Support\Facades\Log;

/**
 * Aggregates and syncs Facebook analytics data.
 *
 * FIXED:
 * - Correct metric mapping (reach vs impressions)
 * - page_new_likes documented as follower proxy
 * - posts_published counted from actual posts
 * - Safe division with zero checks
 * - Proper date handling
 */
class AnalyticsAggregator
{
    public function __construct(
        protected FacebookAnalyticsGraphService $graphService
    ) {}

    public function syncPage(FacebookAnalyticsPage $page): void
    {
        $info = $this->graphService->getPageInfo($page->page_id, $page->access_token);

        if ($info !== null) {
            $page->update([
                'name' => $info['name'] ?? $page->name,
                'category' => $info['category'] ?? $page->category,
                'followers_count' => $info['followers_count'] ?? $page->followers_count,
            ]);
        }

        $this->syncPosts($page);
        $this->syncInsights($page);
    }

    protected function syncPosts(FacebookAnalyticsPage $page): void
    {
        $limit = (int) config('facebook-automation.analytics.sync.posts_limit', 50);
        $posts = $this->graphService->getPagePosts($page->page_id, $page->access_token, $limit);

        foreach ($posts as $postData) {
            $insights = collect($postData['insights']['data'] ?? [])->keyBy('name');
            $reactions = $postData['reactions']['summary']['total_count'] ?? 0;

            // Extract individual reaction types if available
            $reactionBreakdown = collect($postData['reactions']['data'] ?? [])
                ->groupBy('type')
                ->map(fn ($group) => $group->count())
                ->toArray();

            FacebookAnalyticsPost::updateOrCreate(
                ['post_id' => $postData['id']],
                [
                    'page_id' => $page->id,
                    'content' => $postData['message'] ?? null,
                    'published_at' => $postData['created_time'] ?? null,
                    'synced_at' => now(),

                    // Reactions
                    'likes_count' => $reactionBreakdown['LIKE'] ?? ($postData['likes']['summary']['total_count'] ?? 0),
                    'love_count' => $reactionBreakdown['LOVE'] ?? 0,
                    'wow_count' => $reactionBreakdown['WOW'] ?? 0,
                    'haha_count' => $reactionBreakdown['HAHA'] ?? 0,
                    'sad_count' => $reactionBreakdown['SAD'] ?? 0,
                    'angry_count' => $reactionBreakdown['ANGRY'] ?? 0,

                    'comments_count' => $postData['comments']['summary']['total_count'] ?? 0,
                    'shares_count' => $postData['shares']['count'] ?? 0,

                    // FIXED: Separate reach and impressions
                    'reach_count' => $insights->get('post_reach')['values'][0]['value']
                        ?? $insights->get('post_impressions_unique')['values'][0]['value']
                        ?? 0,
                    'impressions_count' => $insights->get('post_impressions')['values'][0]['value'] ?? 0,
                    'clicks_count' => $insights->get('post_clicks')['values'][0]['value'] ?? 0,

                    'raw_data' => $postData,
                ]
            );
        }
    }

    protected function syncInsights(FacebookAnalyticsPage $page): void
    {
        $days = (int) config('facebook-automation.analytics.sync.insights_days', 30);
        $since = Carbon::now()->subDays($days)->format('Y-m-d');
        $until = Carbon::now()->format('Y-m-d');

        $insights = $this->graphService->getPageInsights(
            $page->page_id,
            $page->access_token,
            'day',
            $since,
            $until
        );

        // Count posts published per date for posts_published field
        $postsByDate = $page->posts()
            ->whereNotNull('published_at')
            ->where('published_at', '>=', Carbon::now()->subDays($days))
            ->get()
            ->groupBy(fn ($post) => $post->published_at->format('Y-m-d'))
            ->map(fn ($group) => $group->count())
            ->toArray();

        foreach ($insights as $insight) {
            $metricName = $insight['name'];

            foreach ($insight['values'] as $value) {
                $date = Carbon::parse($value['end_time'])->format('Y-m-d');

                $record = FacebookAnalyticsInsight::firstOrNew([
                    'page_id' => $page->id,
                    'date' => $date,
                ]);

                match ($metricName) {
                    // FIXED: page_new_likes is a proxy for new followers
                    'page_new_likes' => $record->new_followers = (int) ($value['value'] ?? 0),

                    // FIXED: Separate reach and impressions
                    'page_impressions_unique' => $record->total_reach = (int) ($value['value'] ?? 0),
                    'page_impressions' => $record->total_impressions = (int) ($value['value'] ?? 0),

                    // FIXED: Use page_post_engagements for engagement
                    'page_post_engagements' => $record->total_engagement = (int) ($value['value'] ?? 0),

                    'page_messages_received' => $record->messages_received = (int) ($value['value'] ?? 0),
                    'page_messages_replied' => $record->messages_replied = (int) ($value['value'] ?? 0),
                    'page_response_rate' => $record->response_rate = (float) ($value['value'] ?? 0),
                    // FIXED: Convert seconds to minutes
                    'page_response_time' => $record->avg_response_time = round((($value['value'] ?? 0) / 60), 2),
                    default => null,
                };

                // Set posts_published from actual post count
                $record->posts_published = $postsByDate[$date] ?? 0;

                $record->save();
            }
        }
    }

    /**
     * Get dashboard statistics for a page.
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(FacebookAnalyticsPage $page, int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        $sinceDate = $since->format('Y-m-d');

        $posts = $page->posts()
            ->where('published_at', '>=', $since)
            ->get();

        $insights = $page->insights()
            ->where('date', '>=', $sinceDate)
            ->get();

        // FIXED: Calculate engagement rate from actual posts, not response_rate
        $engagementRates = $posts->map(fn ($post) => $post->engagementRate())->filter(fn ($rate) => $rate > 0);

        return [
            'total_posts' => $posts->count(),
            'total_reach' => $insights->sum('total_reach'),
            'total_impressions' => $insights->sum('total_impressions'),
            'total_engagement' => $insights->sum('total_engagement'),
            'avg_engagement_rate' => $engagementRates->isNotEmpty() ? round($engagementRates->avg(), 2) : 0.0,
            'total_likes' => $posts->sum('likes_count'),
            'total_comments' => $posts->sum('comments_count'),
            'total_shares' => $posts->sum('shares_count'),
            'total_reactions' => $posts->sum(fn ($p) => $p->totalReactions()),
            'response_rate' => round($insights->avg('response_rate') ?? 0, 2),
            'avg_response_time' => round($insights->avg('avg_response_time') ?? 0, 2),
            'followers_growth' => $insights->sum('new_followers'),
            'top_posts' => $posts->sortByDesc('engagementRate')->take(5)->values(),
            'daily_insights' => $insights->sortBy('date')->values(),
        ];
    }
}
