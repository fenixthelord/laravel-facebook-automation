<?php

namespace Fenixthelord\FacebookAutomation;

use Filament\Contracts\Plugin;
use Filament\Panel;

class FacebookAutomationPlugin implements Plugin
{
    public function getId(): string
    {
        return 'laravel-facebook-automation';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public function register(Panel $panel): void
    {
        $panel
            ->discoverResources(
                in: __DIR__ . '/Filament/Resources',
                for: 'Fenixthelord\\FacebookAutomation\\Filament\\Resources',
            )
            ->discoverPages(
                in: __DIR__ . '/Filament/Pages',
                for: 'Fenixthelord\\FacebookAutomation\\Filament\\Pages',
            );
    }

    public function boot(Panel $panel): void
    {
        // No panel-specific boot logic is required.
    }
}
