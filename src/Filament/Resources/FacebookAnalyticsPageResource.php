<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAnalyticsPageResource\Pages;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FacebookAnalyticsPageResource extends Resource
{
    protected static ?string $model = FacebookAnalyticsPage::class;
    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $navigationGroup = 'Facebook Automation';
    protected static ?string $navigationLabel = 'Analytics Pages';
    protected static ?int $navigationSort = 101;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Page Information')->schema([
                Forms\Components\TextInput::make('page_id')->required()->unique(ignoreRecord: true)->placeholder('123456789012345'),
                Forms\Components\TextInput::make('name')->required(),
                Forms\Components\TextInput::make('category')->placeholder('Retail / E-commerce'),
            ]),
            Forms\Components\Section::make('Access')->schema([
                Forms\Components\TextInput::make('access_token')->required()->password()->revealable()->helperText('Page Access Token from Meta Developer'),
                Forms\Components\Toggle::make('is_active')->default(true)->helperText('Disable to pause syncing'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('font-bold'),
            Tables\Columns\TextColumn::make('page_id')->copyable()->fontFamily('mono')->size('sm'),
            Tables\Columns\TextColumn::make('followers_count')->numeric()->sortable()->icon('heroicon-m-users'),
            Tables\Columns\IconColumn::make('is_active')->boolean(),
            Tables\Columns\TextColumn::make('updated_at')->since()->sortable(),
        ])->filters([
            Tables\Filters\TernaryFilter::make('is_active'),
        ])->actions([
            Tables\Actions\EditAction::make(),
            Tables\Actions\Action::make('sync')->icon('heroicon-m-arrow-path')->color('success')->requiresConfirmation()
                ->action(function (FacebookAnalyticsPage $record) {
                    \Illuminate\Support\Facades\Artisan::call('facebook-automation:analytics:sync', ['--page' => $record->page_id]);
                })->after(fn () => redirect(request()->header('Referer'))),
            Tables\Actions\Action::make('export_pdf')->icon('heroicon-m-document-arrow-down')->color('warning')
                ->action(function (FacebookAnalyticsPage $record) {
                    $service = app(\Fenixthelord\FacebookAutomation\Services\AnalyticsExportService::class);
                    $url = $service->exportPdf($record);
                    redirect($url);
                }),
        ])->bulkActions([
            Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFacebookAnalyticsPages::route('/'),
            'create' => Pages\CreateFacebookAnalyticsPage::route('/create'),
            'edit' => Pages\EditFacebookAnalyticsPage::route('/{record}/edit'),
        ];
    }
}
