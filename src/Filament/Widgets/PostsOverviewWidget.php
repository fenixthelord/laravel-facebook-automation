<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Services\AnalyticsAggregator;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class PostsOverviewWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public ?int $selectedPage = null;

    #[On('page-selected')]
    public function updatePage($pageId): void
    {
        $this->selectedPage = is_numeric($pageId) ? (int) $pageId : null;
    }

    protected function getStats(): array
    {
        if (! $this->selectedPage) {
            return [Stat::make('Select a Page', 'Choose a page above')];
        }

        $page = FacebookAnalyticsPage::query()->find($this->selectedPage);

        if (! $page) {
            return [];
        }

        $data = app(AnalyticsAggregator::class)->getDashboardStats($page);

        return [
            Stat::make('Total Posts', number_format($data['total_posts']))
                ->description('Last 30 days')
                ->icon('heroicon-m-document-text'),
            Stat::make('Audience Volume', number_format($data['audience_volume']))
                ->description('Sum of daily unique Media Viewers; legacy reach fallback')
                ->icon('heroicon-m-eye'),
            Stat::make('Post Engagement Rate', number_format($data['avg_engagement_rate'], 2).'%')
                ->description('Weighted by post unique audience')
                ->icon('heroicon-m-hand-thumb-up'),
            Stat::make('Total Reactions', number_format($data['total_reactions']))
                ->icon('heroicon-m-heart'),
            Stat::make('Messaging Response Rate', number_format($data['response_rate'], 1).'%')
                ->description('Separate from post engagement')
                ->icon('heroicon-m-chat-bubble-left-right'),
            Stat::make('New Followers', number_format($data['followers_growth']))
                ->icon('heroicon-m-user-group'),
        ];
    }
}
