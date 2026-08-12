<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Services;

use Carbon\Carbon;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost;
use Illuminate\Support\Facades\Log;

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
            $reactionsTotal = $postData['reactions']['summary']['total_count'] ?? 0;
            $likesTotal = $postData['likes']['summary']['total_count'] ?? 0;

            FacebookAnalyticsPost::updateOrCreate(
                ['post_id' => $postData['id']],
                [
                    'page_id' => $page->id,
                    'content' => $postData['message'] ?? null,
                    'published_at' => $postData['created_time'] ?? null,
                    'synced_at' => now(),

                    'likes_count' => $likesTotal,
                    'love_count' => 0,
                    'wow_count' => 0,
                    'haha_count' => 0,
                    'sad_count' => 0,
                    'angry_count' => 0,

                    'comments_count' => $postData['comments']['summary']['total_count'] ?? 0,
                    'shares_count' => $postData['shares']['count'] ?? 0,

                    'reach_count' => (int) (
                        $insights->get('post_reach')['values'][0]['value']
                        ?? $insights->get('post_impressions_unique')['values'][0]['value']
                        ?? 0
                    ),
                    'impressions_count' => (int) (
                        $insights->get('post_impressions')['values'][0]['value'] ?? 0
                    ),
                    'clicks_count' => (int) (
                        $insights->get('post_clicks')['values'][0]['value'] ?? 0
                    ),

                    'raw_data' => $this->sanitizeRawData($postData),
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

        if (empty($insights)) {
            Log::warning('Analytics sync: empty insights response, skipping insight sync', [
                'page_id' => $page->page_id,
            ]);

            return;
        }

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
                    'page_new_likes' => $record->new_followers = (int) ($value['value'] ?? 0),
                    'page_impressions_unique' => $record->total_reach = (int) ($value['value'] ?? 0),
                    'page_impressions' => $record->total_impressions = (int) ($value['value'] ?? 0),
                    'page_post_engagements' => $record->total_engagement = (int) ($value['value'] ?? 0),
                    'page_messages_received' => $record->messages_received = (int) ($value['value'] ?? 0),
                    'page_messages_replied' => $record->messages_replied = (int) ($value['value'] ?? 0),
                    'page_response_rate' => $record->response_rate = (float) ($value['value'] ?? 0),
                    'page_response_time' => $record->avg_response_time = round((($value['value'] ?? 0) / 60), 2),
                    default => null,
                };

                $record->posts_published = $postsByDate[$date] ?? 0;
                $record->save();
            }
        }
    }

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

        $totalReach = $posts->sum('reach_count');
        $totalEngagements = $posts->sum(fn ($p) => $p->totalReactions() + $p->comments_count + $p->shares_count);
        $weightedEngagementRate = $totalReach > 0
            ? round(($totalEngagements / $totalReach) * 100, 2)
            : 0.0;

        $topPosts = $posts
            ->sortByDesc(fn (FacebookAnalyticsPost $post) => $post->engagementRate())
            ->take(5)
            ->values();

        return [
            'total_posts' => $posts->count(),
            'total_reach' => $insights->sum('total_reach'),
            'total_impressions' => $insights->sum('total_impressions'),
            'total_engagement' => $insights->sum('total_engagement'),
            'avg_engagement_rate' => $weightedEngagementRate,
            'total_likes' => $posts->sum('likes_count'),
            'total_comments' => $posts->sum('comments_count'),
            'total_shares' => $posts->sum('shares_count'),
            'total_reactions' => $posts->sum(fn ($p) => $p->totalReactions()),
            'response_rate' => round($insights->avg('response_rate') ?? 0, 2),
            'avg_response_time' => round($insights->avg('avg_response_time') ?? 0, 2),
            'followers_growth' => $insights->sum('new_followers'),
            'top_posts' => $topPosts,
            'daily_insights' => $insights->sortBy('date')->values(),
        ];
    }

    protected function sanitizeRawData(array $data): array
    {
        unset($data['access_token']);

        return $data;
    }
}