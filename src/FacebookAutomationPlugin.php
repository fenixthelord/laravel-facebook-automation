<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation;

use Filament\Contracts\Plugin;
use Filament\Panel;

class FacebookAutomationPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'laravel-facebook-automation';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->discoverResources(
                in: __DIR__.'/Filament/Resources',
                for: 'Fenixthelord\\FacebookAutomation\\Filament\\Resources',
            )
            ->discoverPages(
                in: __DIR__.'/Filament/Pages',
                for: 'Fenixthelord\\FacebookAutomation\\Filament\\Pages',
            )
            ->discoverWidgets(
                in: __DIR__.'/Filament/Widgets',
                for: 'Fenixthelord\\FacebookAutomation\\Filament\\Widgets',
            );
    }

    public function boot(Panel $panel): void
    {
        // No panel-specific boot logic is required.
    }
}
