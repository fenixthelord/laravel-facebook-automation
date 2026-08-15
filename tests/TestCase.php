<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Tests;

use Fenixthelord\FacebookAutomation\FacebookAutomationServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [FacebookAutomationServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('facebook-automation.filament.enabled', false);
        $app['config']->set('facebook-automation.schedule.register', false);
        $app['config']->set('facebook-automation.graph.retry_attempts', 1);
        $app['config']->set('facebook-automation.graph.retry_delay_ms', 0);
    }

    protected function defineDatabaseMigrations(): void
    {
        $coreMigration = include __DIR__.'/../database/migrations/create_facebook_automation_tables.php.stub';
        $coreMigration->up();

        $analyticsMigration = include __DIR__.'/../database/migrations/2026_08_12_000001_create_facebook_analytics_tables.php';
        $analyticsMigration->up();
    }
}
