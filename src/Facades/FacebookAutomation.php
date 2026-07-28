<?php

namespace Fenixthelord\FacebookAutomation\Facades;

use Illuminate\Support\Facades\Facade;

class FacebookAutomation extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Fenixthelord\FacebookAutomation\Services\FacebookAutomationManager::class;
    }
}
