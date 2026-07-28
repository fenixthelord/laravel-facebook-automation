<?php

namespace Fenixthelord\FacebookAutomation\Facades;

use Fenixthelord\FacebookAutomation\Services\FacebookAutomationManager;
use Illuminate\Support\Facades\Facade;

class FacebookAutomation extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return FacebookAutomationManager::class;
    }
}
