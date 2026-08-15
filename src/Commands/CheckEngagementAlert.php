<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Commands;

use Carbon\Carbon;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost;
use Fenixthelord\FacebookAutomation\Notifications\LowEngagementAlert;
use Fenixthelord\FacebookAutomation\Support\SecretRedactor;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class CheckEngagementAlert extends Command
{
    protected $signature = 'facebook-automation:check-alerts {--page= : Specific page ID to check}';

    protected $description = 'Check post engagement and audience-drop alerts for monitored Facebook pages.';

    public function handle(): int
    {
        if (! config('facebook-automation.analytics.alerts.enabled', true)) {
            $this->info('Analytics alerts are disabled via config.');

            return self::SUCCESS;
        }

        $query = FacebookAnalyticsPage::query()->where('is_active', true);

        if ($pageId = $this->option('page')) {
            $query->where('page_id', $pageId);
        }

        $pages = $query->get();

        if ($pages->isEmpty()) {
            $this->warn('No active analytics pages found.');

            return self::SUCCESS;
        }

        $alertCount = 0;

        foreach ($pages as $page) {
            $alertCount += $this->checkPage($page);
        }

        $this->info("Alerts check completed. {$alertCount} alert condition(s) detected.");

        return self::SUCCESS;
    }

    protected function checkPage(FacebookAnalyticsPage $page): int
    {
        $engagementThreshold = max(0.0, (float) config(
            'facebook-automation.analytics.alerts.engagement_rate_threshold',
            2.0,
        ));
        $audienceDropThreshold = max(0.0, (float) config(
            'facebook-automation.analytics.alerts.reach_drop_threshold',
            30.0,
        ));

        $today = Carbon::today();
        $lastWeekStart = $today->copy()->subDays(7)->startOfDay();
        $lastWeekEnd = $today->copy()->subDay()->endOfDay();
        $previousWeekStart = $today->copy()->subDays(14)->startOfDay();
        $previousWeekEnd = $today->copy()->subDays(8)->endOfDay();

        $lastWeekPosts = $page->posts()
            ->whereBetween('published_at', [$lastWeekStart, $lastWeekEnd])
            ->get();
        $lastWeekPostAudience = (int) $lastWeekPosts->sum(
            fn (FacebookAnalyticsPost $post): int => $post->audienceCount(),
        );
        $lastWeekPostEngagements = (int) $lastWeekPosts->sum(
            fn (FacebookAnalyticsPost $post): int => $post->calculatedEngagements(),
        );
        $lastWeekEngagementRate = $lastWeekPostAudience > 0
            ? round(($lastWeekPostEngagements / $lastWeekPostAudience) * 100, 2)
            : null;

        $lastWeekInsights = FacebookAnalyticsInsight::query()
            ->where('page_id', $page->id)
            ->whereBetween('date', [$lastWeekStart->format('Y-m-d'), $lastWeekEnd->format('Y-m-d')])
            ->get();
        $previousWeekInsights = FacebookAnalyticsInsight::query()
            ->where('page_id', $page->id)
            ->whereBetween('date', [$previousWeekStart->format('Y-m-d'), $previousWeekEnd->format('Y-m-d')])
            ->get();

        $lastAudienceAverage = $this->averageAudience($lastWeekInsights);
        $previousAudienceAverage = $this->averageAudience($previousWeekInsights);
        $audienceDropPercent = $previousAudienceAverage !== null && $previousAudienceAverage > 0 && $lastAudienceAverage !== null
            ? round((($previousAudienceAverage - $lastAudienceAverage) / $previousAudienceAverage) * 100, 2)
            : null;

        $alerts = [];

        if ($lastWeekEngagementRate !== null && $lastWeekEngagementRate < $engagementThreshold) {
            $alerts[] = [
                'type' => 'low_engagement',
                'message' => "Post engagement rate is {$lastWeekEngagementRate}% (threshold: {$engagementThreshold}%).",
                'value' => $lastWeekEngagementRate,
            ];
        }

        if ($audienceDropPercent !== null && $audienceDropPercent > $audienceDropThreshold) {
            $alerts[] = [
                'type' => 'audience_drop',
                'message' => "Daily unique audience dropped by {$audienceDropPercent}% compared with the previous complete week.",
                'value' => $audienceDropPercent,
            ];
        }

        if ($alerts === []) {
            return 0;
        }

        $this->sendAlerts($page, $alerts);

        return count($alerts);
    }

    protected function averageAudience(Collection $insights): ?float
    {
        $values = $insights
            ->map(fn (FacebookAnalyticsInsight $insight): ?int => $insight->audienceValue())
            ->filter(fn (?int $value): bool => $value !== null)
            ->values();

        return $values->isEmpty() ? null : (float) $values->average();
    }

    protected function sendAlerts(FacebookAnalyticsPage $page, array $alerts): void
    {
        $notification = new LowEngagementAlert($page, $alerts);

        foreach ($this->emailRecipients() as $email) {
            Notification::route('mail', $email)->notify($notification);
        }

        $slackWebhook = trim((string) config('facebook-automation.analytics.alerts.notify_slack_webhook'));

        if ($this->isValidSlackWebhook($slackWebhook)) {
            $this->sendSlackAlert($page, $alerts, $slackWebhook);
        }
    }

    protected function emailRecipients(): array
    {
        $configured = config('facebook-automation.analytics.alerts.notify_email');
        $values = is_array($configured) ? $configured : explode(',', (string) $configured);

        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $email): string => trim((string) $email),
            $values,
        ), static fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)));
    }

    protected function isValidSlackWebhook(string $webhook): bool
    {
        if ($webhook === '' || filter_var($webhook, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($webhook);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && strtolower((string) ($parts['host'] ?? '')) === 'hooks.slack.com';
    }

    protected function sendSlackAlert(FacebookAnalyticsPage $page, array $alerts, string $webhook): void
    {
        try {
            $response = Http::timeout(15)->post($webhook, [
                'text' => "Facebook Analytics Alert: {$page->name}",
                'attachments' => [[
                    'color' => 'danger',
                    'fields' => collect($alerts)->map(fn (array $alert): array => [
                        'title' => $alert['type'] === 'low_engagement' ? 'Low Engagement' : 'Audience Drop',
                        'value' => $alert['message'],
                        'short' => false,
                    ])->all(),
                ]],
            ]);

            if ($response->failed()) {
                Log::warning('FACEBOOK_AUTOMATION_SLACK_ALERT_FAILED', [
                    'page_id' => $page->page_id,
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $exception) {
            Log::warning('FACEBOOK_AUTOMATION_SLACK_ALERT_FAILED', [
                'page_id' => $page->page_id,
                'error' => SecretRedactor::exception($exception),
            ]);
        }
    }
}
