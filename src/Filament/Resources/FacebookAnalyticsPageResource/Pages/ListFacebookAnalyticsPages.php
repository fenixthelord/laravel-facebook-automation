<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAnalyticsPageResource\Pages;

use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAnalyticsPageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFacebookAnalyticsPages extends ListRecords
{
    protected static string $resource = FacebookAnalyticsPageResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('sync_all')->label('Sync All')->icon('heroicon-m-arrow-path')->color('primary')
                ->action(fn () => \Illuminate\Support\Facades\Artisan::call('facebook-automation:analytics:sync')),
            Actions\Action::make('export_all')->label('Export All PDF')->icon('heroicon-m-document-arrow-down')->color('warning')
                ->action(function () {
                    $pages = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::where('is_active', true)->get();
                    $service = app(\Fenixthelord\FacebookAutomation\Services\AnalyticsExportService::class);
                    foreach ($pages as $page) $service->exportPdf($page);
                    redirect(request()->header('Referer'));
                }),
        ];
    }
}
