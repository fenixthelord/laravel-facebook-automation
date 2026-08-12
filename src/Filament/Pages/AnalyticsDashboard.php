<?php

namespace Fenixthelord\FacebookAutomation\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class AnalyticsDashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';
    protected static ?string $navigationLabel = 'Analytics';
    protected static ?string $title = 'Facebook Analytics';
    protected static ?string $slug = 'facebook-analytics';
    protected static ?string $navigationGroup = 'Facebook Automation';
    protected static ?int $navigationSort = 100;

    public function getWidgets(): array
    {
        return [
            \Fenixthelord\FacebookAutomation\Filament\Widgets\PageSelectorWidget::class,
            \Fenixthelord\FacebookAutomation\Filament\Widgets\PostsOverviewWidget::class,
            \Fenixthelord\FacebookAutomation\Filament\Widgets\EngagementChartWidget::class,
            \Fenixthelord\FacebookAutomation\Filament\Widgets\ResponseRateWidget::class,
            \Fenixthelord\FacebookAutomation\Filament\Widgets\TopProductsWidget::class,
            \Fenixthelord\FacebookAutomation\Filament\Widgets\RecentActivityWidget::class,
            \Fenixthelord\FacebookAutomation\Filament\Widgets\PageComparisonWidget::class,
        ];
    }
}
