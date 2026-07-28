<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources\FacebookPostResource\Pages;

use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookPostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFacebookPosts extends ListRecords
{
    protected static string $resource = FacebookPostResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
