<?php

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class ResponseRateWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 4;
    public ?int $selectedPage = null;

    #[On('page-selected')]
    public function updatePage($pageId): void { $this->selectedPage = $pageId; }

    protected function getStats(): array
    {
        if (!$this->selectedPage) return [];
        $insights = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsInsight::where('page_id', $this->selectedPage)->where('date', '>=', now()->subDays(30))->get();
        $avgResponse = $insights->avg('avg_response_time') ?? 0;
        return [
            Stat::make('Messages Received', number_format($insights->sum('messages_received')))->icon('heroicon-m-inbox'),
            Stat::make('Messages Replied', number_format($insights->sum('messages_replied')))->icon('heroicon-m-paper-airplane'),
            Stat::make('Avg Response Time', $avgResponse < 1 ? '< 1 min' : round($avgResponse) . ' min')->description('Target: < 15 min')->color($avgResponse <= 15 ? 'success' : 'danger')->icon('heroicon-m-clock'),
        ];
    }
}
