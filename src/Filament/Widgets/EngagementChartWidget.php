<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

class EngagementChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Audience vs Meta Engagement (30 Days)';

    protected int|string|array $columnSpan = 2;

    protected static ?int $sort = 2;

    public ?int $selectedPage = null;

    #[On('page-selected')]
    public function updatePage($pageId): void
    {
        $this->selectedPage = is_numeric($pageId) ? (int) $pageId : null;
        $this->updateChartData();
    }

    protected function getData(): array
    {
        if (! $this->selectedPage) {
            return ['datasets' => [], 'labels' => []];
        }

        $insights = FacebookAnalyticsInsight::query()
            ->where('page_id', $this->selectedPage)
            ->where('date', '>=', now()->subDays(30)->format('Y-m-d'))
            ->orderBy('date')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Unique Audience',
                    'data' => $insights->map(fn (FacebookAnalyticsInsight $insight): int => $insight->audienceCount())->all(),
                ],
                [
                    'label' => 'Meta Engagement',
                    'data' => $insights->pluck('total_engagement')->map(fn ($value): int => (int) ($value ?? 0))->all(),
                ],
            ],
            'labels' => $insights->pluck('date')->map(fn ($date): string => $date->format('M d'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
