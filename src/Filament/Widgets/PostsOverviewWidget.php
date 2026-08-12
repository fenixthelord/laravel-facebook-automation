<?php

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class PostsOverviewWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 1;
    public ?int $selectedPage = null;

    #[On('page-selected')]
    public function updatePage($pageId): void { $this->selectedPage = $pageId; }

    protected function getStats(): array
    {
        if (!$this->selectedPage) return [Stat::make('Select a Page', 'Choose a page above')];
        $page = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::find($this->selectedPage);
        if (!$page) return [];
        $data = app(\Fenixthelord\FacebookAutomation\Services\AnalyticsAggregator::class)->getDashboardStats($page);
        return [
            Stat::make('Total Posts', number_format($data['total_posts']))->description('Last 30 days')->icon('heroicon-m-document-text')->color('primary'),
            Stat::make('Total Reach', number_format($data['total_reach']))->description('People who saw content')->icon('heroicon-m-eye')->color('success'),
            Stat::make('Engagement Rate', number_format($data['avg_engagement_rate'], 2) . '%')->description('Average per post')->icon('heroicon-m-hand-thumb-up')->color('warning'),
            Stat::make('Total Likes', number_format($data['total_likes']))->icon('heroicon-m-heart')->color('danger'),
            Stat::make('Response Rate', number_format($data['response_rate'], 1) . '%')->description('Messages replied')->icon('heroicon-m-chat-bubble-left-right')->color('info'),
            Stat::make('Followers Growth', '+' . number_format($data['followers_growth']))->icon('heroicon-m-user-group')->color('success'),
        ];
    }
}
