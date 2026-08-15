<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Tests\Feature;

use Carbon\Carbon;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost;
use Fenixthelord\FacebookAutomation\Notifications\LowEngagementAlert;
use Fenixthelord\FacebookAutomation\Tests\TestCase;
use Illuminate\Support\Facades\Notification;

class CheckEngagementAlertTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_alerts_use_post_engagement_and_non_overlapping_audience_windows(): void
    {
        Carbon::setTestNow('2026-08-15 12:00:00');
        config()->set('facebook-automation.analytics.alerts.enabled', true);
        config()->set('facebook-automation.analytics.alerts.engagement_rate_threshold', 2.0);
        config()->set('facebook-automation.analytics.alerts.reach_drop_threshold', 30.0);
        config()->set('facebook-automation.analytics.alerts.notify_email', 'ops@example.test');
        config()->set('facebook-automation.analytics.alerts.notify_slack_webhook', null);
        Notification::fake();

        $page = FacebookAnalyticsPage::query()->create([
            'page_id' => 'page-alert',
            'name' => 'Alert Page',
            'access_token' => 'token',
            'is_active' => true,
        ]);

        FacebookAnalyticsPost::query()->create([
            'page_id' => $page->id,
            'post_id' => 'post-alert',
            'published_at' => '2026-08-10 12:00:00',
            'media_viewers_count' => 100,
            'reactions_count' => 1,
            'likes_count' => 1,
            'comments_count' => 0,
            'shares_count' => 0,
            'clicks_count' => 0,
        ]);

        FacebookAnalyticsInsight::query()->create([
            'page_id' => $page->id,
            'date' => '2026-08-10',
            'total_media_viewers' => 50,
            'posts_published' => 1,
        ]);
        FacebookAnalyticsInsight::query()->create([
            'page_id' => $page->id,
            'date' => '2026-08-03',
            'total_media_viewers' => 100,
            'posts_published' => 0,
        ]);

        $this->artisan('facebook-automation:check-alerts')->assertExitCode(0);

        Notification::assertSentOnDemandTimes(LowEngagementAlert::class, 1);
    }

    public function test_zero_audience_is_counted_as_a_real_value_in_weekly_drop_average(): void
    {
        $command = new class extends \Fenixthelord\FacebookAutomation\Commands\CheckEngagementAlert {
            public function publicAverageAudience(\Illuminate\Support\Collection $insights): ?float
            {
                return $this->averageAudience($insights);
            }
        };

        $values = collect([
            new FacebookAnalyticsInsight(['total_media_viewers' => 0]),
            new FacebookAnalyticsInsight(['total_media_viewers' => 100]),
            new FacebookAnalyticsInsight(['total_media_viewers' => null, 'total_reach' => null]),
        ]);

        $this->assertSame(50.0, $command->publicAverageAudience($values));
    }

    public function test_alerts_do_not_assume_an_application_user_model_or_send_without_recipients(): void
    {
        Carbon::setTestNow('2026-08-15 12:00:00');
        config()->set('facebook-automation.analytics.alerts.notify_email', null);
        config()->set('facebook-automation.analytics.alerts.notify_slack_webhook', null);
        Notification::fake();

        $page = FacebookAnalyticsPage::query()->create([
            'page_id' => 'page-no-recipient',
            'name' => 'No Recipient',
            'access_token' => 'token',
            'is_active' => true,
        ]);

        FacebookAnalyticsPost::query()->create([
            'page_id' => $page->id,
            'post_id' => 'post-no-recipient',
            'published_at' => '2026-08-10 12:00:00',
            'media_viewers_count' => 100,
            'reactions_count' => 0,
            'likes_count' => 0,
            'comments_count' => 0,
            'shares_count' => 0,
            'clicks_count' => 0,
        ]);
        FacebookAnalyticsInsight::query()->create([
            'page_id' => $page->id,
            'date' => '2026-08-10',
            'total_media_viewers' => 10,
        ]);
        FacebookAnalyticsInsight::query()->create([
            'page_id' => $page->id,
            'date' => '2026-08-03',
            'total_media_viewers' => 100,
        ]);

        $this->artisan('facebook-automation:check-alerts')->assertExitCode(0);

        Notification::assertNothingSent();
    }
}
