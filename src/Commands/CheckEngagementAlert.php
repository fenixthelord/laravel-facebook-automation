<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Commands;

use Carbon\Carbon;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Notifications\LowEngagementAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class CheckEngagementAlert extends Command
{
    protected $signature = 'facebook-automation:check-alerts {--page= : Specific page ID to check}';

    protected $description = 'Check engagement and reach drop alerts for monitored Facebook pages.';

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

        $this->info("Alerts check completed. {$alertCount} alert(s) sent.");

        return self::SUCCESS;
    }

    protected function checkPage(FacebookAnalyticsPage $page): int
    {
        $threshold = (float) config(
            'facebook-automation.analytics.alerts.engagement_rate_threshold',
            2.0
        );

        $reachDropThreshold = (float) config(
            'facebook-automation.analytics.alerts.reach_drop_threshold',
            30.0
        );

        // Non-overlapping weekly windows
        $today = Carbon::today();
        $lastWeekEnd = $today->copy()->subDay()->endOfDay();
        $lastWeekStart = $today->copy()->subDays(7)->startOfDay();
        $previousWeekEnd = $today->copy()->subDays(8)->endOfDay();
        $previousWeekStart = $today->copy()->subDays(14)->startOfDay();

        $lastWeek = FacebookAnalyticsInsight::query()
            ->where('page_id', $page->id)
            ->whereBetween('date', [$lastWeekStart->format('Y-m-d'), $lastWeekEnd->format('Y-m-d')])
            ->get();

        $previousWeek = FacebookAnalyticsInsight::query()
            ->where('page_id', $page->id)
            ->whereBetween('date', [$previousWeekStart->format('Y-m-d'), $previousWeekEnd->format('Y-m-d')])
            ->get();

        if ($lastWeek->isEmpty() || $previousWeek->isEmpty()) {
            return 0;
        }

        // Weighted engagement rate
        $lastWeekTotalReach = $lastWeek->sum('total_reach');
        $lastWeekTotalEngagement = $lastWeek->sum('total_engagement');
        $lastWeekAvgEngagement = $lastWeekTotalReach > 0
            ? round(($lastWeekTotalEngagement / $lastWeekTotalReach) * 100, 2)
            : 0.0;

        $previousWeekAvgReach = $previousWeek->avg('total_reach') ?? 1;
        $lastWeekAvgReach = $lastWeek->avg('total_reach') ?? 0;
        $reachDropPercent = $previousWeekAvgReach > 0
            ? round((($previousWeekAvgReach - $lastWeekAvgReach) / $previousWeekAvgReach) * 100, 2)
            : 0.0;

        $alerts = [];

        if ($lastWeekAvgEngagement < $threshold) {
            $alerts[] = [
                'type' => 'low_engagement',
                'message' => "Engagement rate dropped to {$lastWeekAvgEngagement}% (threshold: {$threshold}%)",
                'value' => $lastWeekAvgEngagement,
            ];
        }

        if ($reachDropPercent > $reachDropThreshold) {
            $alerts[] = [
                'type' => 'reach_drop',
                'message' => "Reach dropped by {$reachDropPercent}% compared to previous week",
                'value' => $reachDropPercent,
            ];
        }

        if (empty($alerts)) {
            return 0;
        }

        $this->sendAlerts($page, $alerts);

        return count($alerts);
    }

    protected function sendAlerts(FacebookAnalyticsPage $page, array $alerts): void
    {
        $notification = new LowEngagementAlert($page, $alerts);

        // Email via on-demand routing (package-safe)
        $email = config('facebook-automation.analytics.alerts.notify_email');
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Notification::route('mail', $email)->notify($notification);
        }

        // Slack webhook
        $slackWebhook = config('facebook-automation.analytics.alerts.notify_slack_webhook');
        if ($slackWebhook) {
            $this->sendSlackAlert($page, $alerts, $slackWebhook);
        }
    }

    protected function sendSlackAlert(FacebookAnalyticsPage $page, array $alerts, string $webhook): void
    {
        try {
            $fields = collect($alerts)->map(fn (array $a): array => [
                'title' => $a['type'] === 'low_engagement' ? 'Low Engagement' : 'Reach Drop',
                'value' => $a['message'],
                'short' => false,
            ])->toArray();

            Http::timeout(15)
                ->post($webhook, [
                    'text' => "⚠️ Facebook Analytics Alert for *{$page->name}*",
                    'attachments' => [
                        [
                            'color' => 'danger',
                            'fields' => $fields,
                        ],
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::warning('Facebook automation Slack alert failed', [
                'page_id' => $page->page_id,
                'exception' => get_class($e),
            ]);
        }
    }
}