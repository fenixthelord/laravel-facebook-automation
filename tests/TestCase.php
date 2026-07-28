<?php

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
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('facebook-automation.filament.enabled', false);
        $app['config']->set('facebook-automation.schedule.register', false);
    }

    protected function defineDatabaseMigrations(): void
    {
        $migration = include __DIR__ . '/../database/migrations/create_facebook_automation_tables.php.stub';
        $migration->up();
    }
}
