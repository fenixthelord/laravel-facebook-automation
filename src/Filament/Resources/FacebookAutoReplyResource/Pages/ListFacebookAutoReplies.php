<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAutoReplyResource\Pages;

use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAutoReplyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFacebookAutoReplies extends ListRecords
{
    protected static string $resource = FacebookAutoReplyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
