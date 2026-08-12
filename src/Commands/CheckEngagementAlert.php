<?php

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Notifications\LowEngagementAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class CheckEngagementAlert extends Command
{
    protected $signature = 'facebook-automation:analytics:check-alerts {--page=}';
    protected $description = 'Check engagement rate and send alerts if below threshold';

    public function handle(): int
    {
        $query = FacebookAnalyticsPage::where('is_active', true);
        if ($pageId = $this->option('page')) $query->where('page_id', $pageId);
        $pages = $query->get();
        $alertCount = 0;
        foreach ($pages as $page) {
            $alertCount += $this->checkPage($page);
        }
        $this->info("Alerts check completed. {$alertCount} alert(s) sent.");
        return self::SUCCESS;
    }

    protected function checkPage(FacebookAnalyticsPage $page): int
    {
        $threshold = 2.0;
        $reachDropThreshold = 30;
        $lastWeek = FacebookAnalyticsInsight::where('page_id', $page->id)->whereBetween('date', [now()->subDays(7)->format('Y-m-d'), now()->format('Y-m-d')])->get();
        $previousWeek = FacebookAnalyticsInsight::where('page_id', $page->id)->whereBetween('date', [now()->subDays(14)->format('Y-m-d'), now()->subDays(7)->format('Y-m-d')])->get();
        if ($lastWeek->isEmpty() || $previousWeek->isEmpty()) return 0;
        $lastWeekAvgEngagement = $lastWeek->avg('response_rate') ?? 0;
        $previousWeekAvgReach = $previousWeek->avg('total_reach') ?? 1;
        $lastWeekAvgReach = $lastWeek->avg('total_reach') ?? 0;
        $reachDropPercent = $previousWeekAvgReach > 0 ? (($previousWeekAvgReach - $lastWeekAvgReach) / $previousWeekAvgReach) * 100 : 0;
        $alerts = [];
        if ($lastWeekAvgEngagement < $threshold) {
            $alerts[] = ['type' => 'low_engagement', 'message' => "Engagement rate dropped to {$lastWeekAvgEngagement}% (threshold: {$threshold}%)", 'value' => $lastWeekAvgEngagement];
        }
        if ($reachDropPercent > $reachDropThreshold) {
            $alerts[] = ['type' => 'reach_drop', 'message' => "Reach dropped by {$reachDropPercent}% compared to last week", 'value' => $reachDropPercent];
        }
        if (empty($alerts)) return 0;
        $this->sendAlerts($page, $alerts);
        return count($alerts);
    }

    protected function sendAlerts(FacebookAnalyticsPage $page, array $alerts): void
    {
        $notification = new LowEngagementAlert($page, $alerts);
        $users = \App\Models\User::all();
        foreach ($users as $user) $user->notify($notification);
        $email = config('facebook-automation.alerts.notify_email');
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            \Illuminate\Support\Facades\Mail::to($email)->send(new \Fenixthelord\FacebookAutomation\Mail\AnalyticsAlertMail($page, $alerts));
        }
        $slack = config('facebook-automation.alerts.notify_slack_webhook');
        if ($slack) {
            \Illuminate\Support\Facades\Http::post($slack, [
                'text' => "⚠️ Facebook Analytics Alert for *{$page->name}*",
                'attachments' => [['color' => 'danger', 'fields' => collect($alerts)->map(fn ($a) => ['title' => $a['type'] === 'low_engagement' ? 'Low Engagement' : 'Reach Drop', 'value' => $a['message'], 'short' => false])->toArray()]],
            ]);
        }
    }
}
