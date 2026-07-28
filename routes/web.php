<?php

use Fenixthelord\FacebookAutomation\Http\Controllers\FacebookWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix((string) config('facebook-automation.routes.prefix', 'facebook-automation'))
    ->middleware((array) config('facebook-automation.routes.middleware', []))
    ->group(function (): void {
        Route::match(['GET', 'POST'], '/webhook', [FacebookWebhookController::class, 'handle'])
            ->name('facebook-automation.webhook');
    });
