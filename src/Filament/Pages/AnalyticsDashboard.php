<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Filament\Pages;

use BackedEnum;
use Fenixthelord\FacebookAutomation\Filament\Widgets\EngagementChartWidget;
use Fenixthelord\FacebookAutomation\Filament\Widgets\PageComparisonWidget;
use Fenixthelord\FacebookAutomation\Filament\Widgets\PageSelectorWidget;
use Fenixthelord\FacebookAutomation\Filament\Widgets\PostsOverviewWidget;
use Fenixthelord\FacebookAutomation\Filament\Widgets\RecentActivityWidget;
use Fenixthelord\FacebookAutomation\Filament\Widgets\ResponseRateWidget;
use Fenixthelord\FacebookAutomation\Filament\Widgets\TopProductsWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use UnitEnum;

class AnalyticsDashboard extends BaseDashboard
{
    protected static string $routePath = '/facebook-analytics';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?string $navigationLabel = 'Analytics';

    protected static ?string $title = 'Facebook Analytics';

    protected static string|UnitEnum|null $navigationGroup = 'Facebook Automation';

    protected static ?int $navigationSort = 100;

    public function getWidgets(): array
    {
        return [
            PageSelectorWidget::class,
            PostsOverviewWidget::class,
            EngagementChartWidget::class,
            ResponseRateWidget::class,
            TopProductsWidget::class,
            RecentActivityWidget::class,
            PageComparisonWidget::class,
        ];
    }
}
