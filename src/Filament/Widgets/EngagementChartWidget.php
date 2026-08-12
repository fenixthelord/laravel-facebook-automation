<?php

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

class EngagementChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Reach vs Engagement (30 Days)';
    protected int|string|array $columnSpan = 2;
    protected static ?int $sort = 2;
    public ?int $selectedPage = null;

    #[On('page-selected')]
    public function updatePage($pageId): void { $this->selectedPage = $pageId; $this->updateChartData(); }

    protected function getData(): array
    {
        if (!$this->selectedPage) return ['datasets' => [], 'labels' => []];
        $insights = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight::where('page_id', $this->selectedPage)->where('date', '>=', now()->subDays(30))->orderBy('date')->get();
        return [
            'datasets' => [
                ['label' => 'Reach', 'data' => $insights->pluck('total_reach')->toArray(), 'borderColor' => '#3b82f6', 'backgroundColor' => 'rgba(59, 130, 246, 0.1)', 'fill' => true, 'tension' => 0.4],
                ['label' => 'Engagement', 'data' => $insights->pluck('total_engagement')->toArray(), 'borderColor' => '#10b981', 'backgroundColor' => 'rgba(16, 185, 129, 0.1)', 'fill' => true, 'tension' => 0.4],
            ],
            'labels' => $insights->pluck('date')->map(fn ($d) => $d->format('M d'))->toArray(),
        ];
    }
    protected function getType(): string { return 'line'; }
}
