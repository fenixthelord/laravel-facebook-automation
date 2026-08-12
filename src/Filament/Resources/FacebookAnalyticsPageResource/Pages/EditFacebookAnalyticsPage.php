<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAnalyticsPageResource\Pages;

use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAnalyticsPageResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFacebookAnalyticsPage extends EditRecord
{
    protected static string $resource = FacebookAnalyticsPageResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}
