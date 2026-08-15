<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Filament\Resources;

use BackedEnum;
use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAnalyticsPageResource\Pages;
use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage;
use Fenixthelord\FacebookAutomation\Services\AnalyticsExportService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Artisan;
use UnitEnum;

class FacebookAnalyticsPageResource extends Resource
{
    protected static ?string $model = FacebookAnalyticsPage::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static string|UnitEnum|null $navigationGroup = 'Facebook Automation';

    protected static ?string $navigationLabel = 'Analytics Pages';

    protected static ?int $navigationSort = 101;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page Information')
                ->schema([
                    TextInput::make('page_id')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(64),
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('category')->maxLength(255),
                ]),
            Section::make('Access')
                ->schema([
                    TextInput::make('access_token')
                        ->password()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText('Stored encrypted by the package model cast.'),
                    Toggle::make('is_active')
                        ->default(true)
                        ->helperText('Disable to pause analytics synchronization.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('page_id')->copyable(),
                TextColumn::make('followers_count')->numeric()->sortable()->placeholder('Unavailable'),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('updated_at')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('sync')
                    ->icon('heroicon-m-arrow-path')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (FacebookAnalyticsPage $record): void {
                        $exitCode = Artisan::call('facebook-automation:analytics:sync', [
                            '--page' => $record->page_id,
                        ]);

                        Notification::make()
                            ->title($exitCode === 0 ? 'Analytics sync completed' : 'Analytics sync failed')
                            ->color($exitCode === 0 ? 'success' : 'danger')
                            ->send();
                    }),
                Action::make('export_pdf')
                    ->icon('heroicon-m-document-arrow-down')
                    ->color('warning')
                    ->visible(fn (): bool => (bool) config('facebook-automation.analytics.exports.enabled', true))
                    ->action(function (FacebookAnalyticsPage $record) {
                        $url = app(AnalyticsExportService::class)->exportPdf($record);

                        return redirect()->away($url);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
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
