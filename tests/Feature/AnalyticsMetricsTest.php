<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Tests\Feature;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost;
use Fenixthelord\FacebookAutomation\Services\AnalyticsAggregator;
use Fenixthelord\FacebookAutomation\Services\FacebookAnalyticsGraphService;
use Fenixthelord\FacebookAutomation\Tests\TestCase;
use Illuminate\Support\Facades\Schema;
use Mockery;

class AnalyticsMetricsTest extends TestCase
{
    public function test_fresh_migration_has_current_and_legacy_metrics_separated(): void
    {
        $this->assertTrue(Schema::hasColumns('facebook_analytics_posts', [
            'media_viewers_count',
            'media_views_count',
            'reach_count',
            'impressions_count',
            'meta_engagements_count',
        ]));
        $this->assertTrue(Schema::hasColumns('facebook_analytics_insights', [
            'total_media_viewers',
            'total_media_views',
            'total_reach',
            'total_impressions',
        ]));
    }

    public function test_post_engagement_uses_calculated_engagements_over_unique_audience(): void
    {
        $post = new FacebookAnalyticsPost([
            'media_viewers_count' => 100,
            'reach_count' => 999,
            'reactions_count' => 10,
            'likes_count' => 4,
            'comments_count' => 5,
            'shares_count' => 2,
            'clicks_count' => 3,
        ]);

        $this->assertSame(20, $post->calculatedEngagements());
        $this->assertSame(100, $post->audienceCount());
        $this->assertSame(20.0, $post->engagementRate());
    }

    public function test_legacy_reach_is_only_a_fallback_for_post_audience(): void
    {
        $post = new FacebookAnalyticsPost([
            'media_viewers_count' => null,
            'reach_count' => 50,
            'reactions_count' => 5,
            'comments_count' => 0,
            'shares_count' => 0,
            'clicks_count' => 0,
        ]);

        $this->assertSame(50, $post->audienceCount());
        $this->assertSame(10.0, $post->engagementRate());
    }

    public function test_sync_populates_current_metrics_without_mixing_views_and_viewers(): void
    {
        $page = FacebookAnalyticsPage::query()->create([
            'page_id' => 'page-1',
            'name' => 'Page One',
            'access_token' => 'page-token',
            'is_active' => true,
        ]);

        $graph = Mockery::mock(FacebookAnalyticsGraphService::class);
        $graph->shouldReceive('getPageInfo')->once()->andReturn([
            'id' => 'page-1',
            'name' => 'Page One Updated',
            'followers_count' => 123,
        ]);
        $graph->shouldReceive('getPagePosts')->once()->andReturn([[
            'id' => 'post-1',
            'message' => 'Hello',
            'created_time' => '2026-08-14T12:00:00+0000',
            'likes' => ['summary' => ['total_count' => 4]],
            'reactions' => ['summary' => ['total_count' => 10]],
            'comments' => ['summary' => ['total_count' => 3]],
            'shares' => ['count' => 2],
            'insights' => ['data' => [
                ['name' => 'post_total_media_view_unique', 'values' => [['value' => 100]]],
                ['name' => 'post_media_view', 'values' => [['value' => 250]]],
                ['name' => 'post_engagements', 'values' => [['value' => 55]]],
                ['name' => 'post_clicks', 'values' => [['value' => 5]]],
            ]],
        ]]);
        $graph->shouldReceive('getPageInsights')->once()->andReturn([
            ['name' => 'page_daily_follows_unique', 'values' => [['value' => 7, 'end_time' => '2026-08-15T00:00:00+0000']]],
            ['name' => 'page_total_media_view_unique', 'values' => [['value' => 1000, 'end_time' => '2026-08-15T00:00:00+0000']]],
            ['name' => 'page_media_view', 'values' => [['value' => 2500, 'end_time' => '2026-08-15T00:00:00+0000']]],
            ['name' => 'page_post_engagements', 'values' => [['value' => 300, 'end_time' => '2026-08-15T00:00:00+0000']]],
        ]);

        (new AnalyticsAggregator($graph))->syncPage($page);

        $post = FacebookAnalyticsPost::query()->where('post_id', 'post-1')->firstOrFail();
        $insight = FacebookAnalyticsInsight::query()->where('page_id', $page->id)->firstOrFail();

        $this->assertSame(100, $post->media_viewers_count);
        $this->assertSame(250, $post->media_views_count);
        $this->assertNull($post->reach_count);
        $this->assertNull($post->impressions_count);
        $this->assertSame(55, $post->meta_engagements_count);
        $this->assertSame(20, $post->calculatedEngagements());
        $this->assertSame(1000, $insight->total_media_viewers);
        $this->assertSame(2500, $insight->total_media_views);
        $this->assertNull($insight->total_reach);
        $this->assertNull($insight->total_impressions);
        $this->assertSame(7, $insight->new_followers);
        $this->assertSame(123, $page->fresh()->followers_count);
    }
}
