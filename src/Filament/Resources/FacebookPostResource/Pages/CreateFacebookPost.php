<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources\FacebookPostResource\Pages;

use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookPostResource;
use Fenixthelord\FacebookAutomation\Jobs\PrepareFacebookPostJob;
use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Filament\Resources\Pages\CreateRecord;

class CreateFacebookPost extends CreateRecord
{
    protected static string $resource = FacebookPostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['source'] = FacebookPost::SOURCE_MANUAL;
        // A manually selected product still needs a trusted product snapshot.
        // Generation resolves the configured ProductProvider and creates that snapshot
        // before a reviewer edits or publishes the post.
        $data['status'] = FacebookPost::STATUS_PENDING_GENERATION;

        return $data;
    }

    protected function afterCreate(): void
    {
        PrepareFacebookPostJob::dispatch($this->record->id);
    }
}
