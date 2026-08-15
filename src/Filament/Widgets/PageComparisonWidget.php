<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Services\AnalyticsAggregator;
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
        $pages = FacebookAnalyticsPage::query()->where('is_active', true)->take(2)->get();

        if ($pages->count() >= 2) {
            $this->pageA = $pages[0]->id;
            $this->pageB = $pages[1]->id;
        }
    }

    public function getPages()
    {
        return FacebookAnalyticsPage::query()->where('is_active', true)->pluck('name', 'id');
    }

    public function getComparisonData(): array
    {
        if (! $this->pageA || ! $this->pageB) {
            return [];
        }

        $pageA = FacebookAnalyticsPage::query()->find($this->pageA);
        $pageB = FacebookAnalyticsPage::query()->find($this->pageB);

        if (! $pageA || ! $pageB) {
            return [];
        }

        $aggregator = app(AnalyticsAggregator::class);
        $statsA = $aggregator->getDashboardStats($pageA, $this->days);
        $statsB = $aggregator->getDashboardStats($pageB, $this->days);

        return [
            'pageA' => ['name' => $pageA->name, 'stats' => $statsA],
            'pageB' => ['name' => $pageB->name, 'stats' => $statsB],
            'differences' => [
                'total_posts' => $this->calcDiff($statsA['total_posts'], $statsB['total_posts']),
                'audience_volume' => $this->calcDiff($statsA['audience_volume'], $statsB['audience_volume']),
                'avg_engagement_rate' => $this->calcDiff($statsA['avg_engagement_rate'], $statsB['avg_engagement_rate']),
                'total_reactions' => $this->calcDiff($statsA['total_reactions'], $statsB['total_reactions']),
                'response_rate' => $this->calcDiff($statsA['response_rate'], $statsB['response_rate']),
                'followers_growth' => $this->calcDiff($statsA['followers_growth'], $statsB['followers_growth']),
            ],
        ];
    }

    protected function calcDiff(float|int $a, float|int $b): array
    {
        $a = (float) $a;
        $b = (float) $b;
        $diff = $a - $b;
        $percent = $b !== 0.0 ? round(($diff / abs($b)) * 100, 1) : 0.0;

        return [
            'value' => $diff,
            'percent' => $percent,
            'winner' => $diff > 0 ? 'A' : ($diff < 0 ? 'B' : 'tie'),
        ];
    }
}
