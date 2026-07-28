<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources\FacebookPostResource\Pages;

use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookPostResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFacebookPost extends EditRecord
{
    protected static string $resource = FacebookPostResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn (): bool => blank($this->record->facebook_post_id))];
    }
}
