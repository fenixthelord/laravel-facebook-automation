<?php

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Filament\Widgets\Widget;

class PageComparisonWidget extends Widget
{
    protected static string $view = 'facebook-automation::widgets.page-comparison';
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 6;
    public ?int $pageA = null;
    public ?int $pageB = null;
    public int $days = 30;

    public function mount(): void
    {
        $pages = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::where('is_active', true)->take(2)->get();
        if ($pages->count() >= 2) { $this->pageA = $pages[0]->id; $this->pageB = $pages[1]->id; }
    }

    public function getPages()
    {
        return \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::where('is_active', true)->pluck('name', 'id');
    }

    public function getComparisonData(): array
    {
        if (!$this->pageA || !$this->pageB) return [];
        $aggregator = app(\Fenixthelord\FacebookAutomation\Services\AnalyticsAggregator::class);
        $pageA = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::find($this->pageA);
        $pageB = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::find($this->pageB);
        if (!$pageA || !$pageB) return [];
        $statsA = $aggregator->getDashboardStats($pageA, $this->days);
        $statsB = $aggregator->getDashboardStats($pageB, $this->days);
        return [
            'pageA' => ['name' => $pageA->name, 'stats' => $statsA],
            'pageB' => ['name' => $pageB->name, 'stats' => $statsB],
            'differences' => [
                'total_posts' => $this->calcDiff($statsA['total_posts'], $statsB['total_posts']),
                'total_reach' => $this->calcDiff($statsA['total_reach'], $statsB['total_reach']),
                'avg_engagement_rate' => $this->calcDiff($statsA['avg_engagement_rate'], $statsB['avg_engagement_rate']),
                'total_likes' => $this->calcDiff($statsA['total_likes'], $statsB['total_likes']),
                'response_rate' => $this->calcDiff($statsA['response_rate'], $statsB['response_rate']),
                'followers_growth' => $this->calcDiff($statsA['followers_growth'], $statsB['followers_growth']),
            ],
        ];
    }

    protected function calcDiff(float $a, float $b): array
    {
        $diff = $a - $b;
        $percent = $b > 0 ? round(($diff / $b) * 100, 1) : 0;
        return ['value' => $diff, 'percent' => $percent, 'winner' => $diff > 0 ? 'A' : ($diff < 0 ? 'B' : 'tie')];
    }
}
