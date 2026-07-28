<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAutoReplyResource\Pages;

use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAutoReplyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFacebookAutoReply extends EditRecord
{
    protected static string $resource = FacebookAutoReplyResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
