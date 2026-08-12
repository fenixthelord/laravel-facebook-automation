<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation;

use Fenixthelord\FacebookAutomation\Commands\CheckEngagementAlert;
use Fenixthelord\FacebookAutomation\Commands\DoctorCommand;
use Fenixthelord\FacebookAutomation\Commands\ExportAnalyticsCommand;
use Fenixthelord\FacebookAutomation\Commands\InstallCommand;
use Fenixthelord\FacebookAutomation\Commands\PrepareCommand;
use Fenixthelord\FacebookAutomation\Commands\PublishDueCommand;
use Fenixthelord\FacebookAutomation\Commands\SyncFacebookAnalyticsCommand;
use Fenixthelord\FacebookAutomation\Contracts\ProductProvider;
use Fenixthelord\FacebookAutomation\Services\DefaultProductProvider;
use Fenixthelord\FacebookAutomation\Services\FacebookAutomationManager;
use Fenixthelord\FacebookAutomation\Services\SettingsRepository;
use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FacebookAutomationServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('facebook-automation')
            ->hasConfigFile()
            ->hasMigration('create_facebook_automation_tables', '2026_08_12_000001_create_facebook_analytics_tables')
            ->hasRoute('web')
            ->hasViews()
            ->hasTranslations()
            ->hasCommands([
                InstallCommand::class,
                PrepareCommand::class,
                PublishDueCommand::class,
                DoctorCommand::class,
                SyncFacebookAnalyticsCommand::class,
                ExportAnalyticsCommand::class,
                CheckEngagementAlert::class,
            ]);
    }

    public function packageRegistered(): void
    {
        $providerClass = (string) config(
            'facebook-automation.products.provider',
            DefaultProductProvider::class,
        );

        $this->app->bind(ProductProvider::class, $providerClass);
        $this->app->singleton(SettingsRepository::class);
        $this->app->singleton(FacebookAutomationManager::class);

        if (config('facebook-automation.filament.enabled', true)) {
            Panel::configureUsing(function (Panel $panel): void {
                $panelIds = (array) config('facebook-automation.filament.panel_ids', ['admin']);

                if ($panelIds !== [] && ! in_array($panel->getId(), $panelIds, true)) {
                    return;
                }

                $panel->plugin(FacebookAutomationPlugin::make());
            });
        }
    }

    public function packageBooted(): void
    {
        \Illuminate\Foundation\Console\AboutCommand::add('Laravel Facebook Automation', fn (): array => [
            'Enabled' => config('facebook-automation.enabled') ? 'yes' : 'no',
            'Graph version' => (string) config('facebook-automation.graph.version'),
            'Queue' => (string) config('facebook-automation.queue.name'),
            'Filament' => config('facebook-automation.filament.enabled') ? 'enabled' : 'disabled',
            'Analytics' => config('facebook-automation.analytics.enabled') ? 'enabled' : 'disabled',
        ]);

        if ($this->app->runningInConsole() && config('facebook-automation.schedule.register', true)) {
            $this->app->booted(function (): void {
                $schedule = $this->app->make(Schedule::class);

                $schedule->command('facebook-automation:prepare')
                    ->everyMinute()
                    ->withoutOverlapping(10);

                $schedule->command('facebook-automation:publish-due')
                    ->everyMinute()
                    ->withoutOverlapping(10);

                if (config('facebook-automation.analytics.enabled', true)) {
                    $syncSchedule = (string) config(
                        'facebook-automation.analytics.sync.schedule',
                        '0 2 * * *'
                    );

                    $schedule->command('facebook-automation:sync-analytics')
                        ->cron($syncSchedule)
                        ->withoutOverlapping(60)
                        ->onOneServer();

                    $schedule->command('facebook-automation:check-alerts')
                        ->dailyAt('09:00')
                        ->withoutOverlapping(60)
                        ->onOneServer();
                }
            });
        }
    }
}