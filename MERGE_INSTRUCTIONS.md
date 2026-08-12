# Analytics Addon - Merge Guide

## Overview
This addon adds Analytics Dashboard, PDF/Excel exports, Page Comparison, Engagement Alerts, and more to your existing `laravel-facebook-automation` package.

## Step 1: Copy Files

Copy the contents of this addon into your package following this mapping:

```
analytics-addon/  →  your-package/
─────────────────────────────────────────
database/migrations/2026_08_12_000001_create_facebook_analytics_tables.php
    → database/migrations/2026_08_12_000001_create_facebook_analytics_tables.php

src/Models/FacebookAnalyticsPage.php
    → src/Models/FacebookAnalyticsPage.php

src/Models/FacebookAnalyticsPost.php
    → src/Models/FacebookAnalyticsPost.php

src/Models/FacebookAnalyticsInsight.php
    → src/Models/FacebookAnalyticsInsight.php

src/Services/FacebookAnalyticsGraphService.php
    → src/Services/FacebookAnalyticsGraphService.php

src/Services/AnalyticsAggregator.php
    → src/Services/AnalyticsAggregator.php

src/Services/AnalyticsExportService.php
    → src/Services/AnalyticsExportService.php

src/Commands/SyncFacebookAnalyticsCommand.php
    → src/Commands/SyncFacebookAnalyticsCommand.php

src/Commands/ExportAnalyticsCommand.php
    → src/Commands/ExportAnalyticsCommand.php

src/Commands/CheckEngagementAlert.php
    → src/Commands/CheckEngagementAlert.php

src/Notifications/LowEngagementAlert.php
    → src/Notifications/LowEngagementAlert.php

src/Mail/AnalyticsAlertMail.php
    → src/Mail/AnalyticsAlertMail.php

src/Filament/Pages/AnalyticsDashboard.php
    → src/Filament/Pages/AnalyticsDashboard.php

src/Filament/Resources/FacebookAnalyticsPageResource.php
    → src/Filament/Resources/FacebookAnalyticsPageResource.php

src/Filament/Resources/FacebookAnalyticsPageResource/Pages/*.php
    → src/Filament/Resources/FacebookAnalyticsPageResource/Pages/*.php

src/Filament/Widgets/*.php
    → src/Filament/Widgets/*.php

resources/views/widgets/*.blade.php
    → resources/views/widgets/*.blade.php

resources/views/exports/*.blade.php
    → resources/views/exports/*.blade.php

resources/views/emails/*.blade.php
    → resources/views/emails/*.blade.php
```

## Step 2: Update composer.json

Add these dependencies:
```json
"require": {
    "maatwebsite/excel": "^3.1",
    "barryvdh/laravel-dompdf": "^2.0"
}
```

Then run:
```bash
composer update
```

## Step 3: Update ServiceProvider

In your `FacebookAutomationServiceProvider.php`, add to `configurePackage()`:

```php
->hasMigrations([
    // ... existing migrations ...
    '2026_08_12_000001_create_facebook_analytics_tables',
])
->hasCommands([
    // ... existing commands ...
    \Fenixthelord\FacebookAutomation\Commands\SyncFacebookAnalyticsCommand::class,
    \Fenixthelord\FacebookAutomation\Commands\ExportAnalyticsCommand::class,
    \Fenixthelord\FacebookAutomation\Commands\CheckEngagementAlert::class,
])
```

And register the new resources/pages/widgets in your plugin or panel provider.

## Step 4: Update Config (config/facebook-automation.php)

Add this section:
```php
'analytics' => [
    'exports' => [
        'enabled' => true,
        'disk' => 'local',
        'path' => 'exports/facebook-automation',
    ],
    'alerts' => [
        'enabled' => true,
        'engagement_rate_threshold' => 2.0,
        'reach_drop_threshold' => 30,
        'notify_email' => env('FACEBOOK_AUTOMATION_ALERT_EMAIL'),
        'notify_slack_webhook' => env('FACEBOOK_AUTOMATION_SLACK_WEBHOOK'),
    ],
],
```

## Step 5: Update .env

```env
FACEBOOK_AUTOMATION_ALERT_EMAIL=admin@yourstore.com
FACEBOOK_AUTOMATION_SLACK_WEBHOOK=https://hooks.slack.com/services/...
```

## Step 6: Register in Panel

In your PanelProvider (e.g., `AdminPanelProvider.php`):

```php
->pages([
    // ... existing pages ...
    \Fenixthelord\FacebookAutomation\Filament\Pages\AnalyticsDashboard::class,
])
->resources([
    // ... existing resources ...
    \Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAnalyticsPageResource::class,
])
->widgets([
    // ... existing widgets ...
    \Fenixthelord\FacebookAutomation\Filament\Widgets\PageSelectorWidget::class,
    \Fenixthelord\FacebookAutomation\Filament\Widgets\PostsOverviewWidget::class,
    \Fenixthelord\FacebookAutomation\Filament\Widgets\EngagementChartWidget::class,
    \Fenixthelord\FacebookAutomation\Filament\Widgets\ResponseRateWidget::class,
    \Fenixthelord\FacebookAutomation\Filament\Widgets\TopProductsWidget::class,
    \Fenixthelord\FacebookAutomation\Filament\Widgets\RecentActivityWidget::class,
    \Fenixthelord\FacebookAutomation\Filament\Widgets\PageComparisonWidget::class,
])
```

## Step 7: Run Migrations

```bash
php artisan migrate
```

## Step 8: Scheduler

In `app/Console/Kernel.php`:
```php
$schedule->command('facebook-automation:analytics:sync')->everySixHours();
$schedule->command('facebook-automation:analytics:check-alerts')->dailyAt('09:00');
```

## Usage

### Sync Analytics
```bash
php artisan facebook-automation:analytics:sync
php artisan facebook-automation:analytics:sync --page=123456
```

### Export Reports
```bash
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=pdf
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=excel
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=posts-excel
```

### Check Alerts
```bash
php artisan facebook-automation:analytics:check-alerts
```

## Features Added
1. ✅ Analytics Dashboard with 7 widgets
2. ✅ PDF/Excel Export (Insights + Posts)
3. ✅ Page Comparison (A vs B)
4. ✅ Engagement Rate Alerts (Email + Slack + Filament DB)
5. ✅ Filament Resource for managing Analytics Pages
