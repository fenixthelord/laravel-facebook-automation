<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources;

use BackedEnum;
use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookPostResource\Pages;
use Fenixthelord\FacebookAutomation\Jobs\PostFacebookLinkCommentJob;
use Fenixthelord\FacebookAutomation\Jobs\PrepareFacebookPostJob;
use Fenixthelord\FacebookAutomation\Jobs\PublishFacebookPostJob;
use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class FacebookPostResource extends Resource
{
    protected static ?string $model = FacebookPost::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|UnitEnum|null $navigationGroup = 'Facebook Automation';

    protected static ?string $navigationLabel = 'Product Posts';

    protected static ?string $modelLabel = 'Facebook post';

    protected static ?string $pluralModelLabel = 'Facebook posts';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('source')->default(FacebookPost::SOURCE_MANUAL),
            Hidden::make('status')->default(FacebookPost::STATUS_PENDING_GENERATION),

            Section::make('Product and schedule')->schema([
                TextInput::make('subject_type')
                    ->label('Product model / morph type')
                    ->default(config('facebook-automation.products.model'))
                    ->required(),
                TextInput::make('subject_id')->label('Product ID')->required(),
                DateTimePicker::make('scheduled_for')->seconds(false),
                Toggle::make('auto_publish')->label('Publish automatically at scheduled time')->default(false),
            ])->columns(2),

            Section::make('Content')->schema([
                Textarea::make('caption')->rows(12)->maxLength(20000),
                Textarea::make('link_comment_message')->label('First-comment link message')->rows(5)->maxLength(1900),
                Textarea::make('private_reply_message')->rows(9)->maxLength(1900),
                Textarea::make('public_reply_message')->rows(3)->maxLength(950),
                TagsInput::make('keywords')->default(['*'])->helperText('* means every comment.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product_snapshot.name')->label('Product')->searchable()->limit(48),
                TextColumn::make('product_snapshot.sku')->label('SKU')->copyable()->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state, FacebookPost $record): string => $record->statusLabel())
                    ->color(fn (string $state, FacebookPost $record): string => $record->statusColor()),
                IconColumn::make('auto_publish')->boolean(),
                TextColumn::make('source')->badge(),
                TextColumn::make('scheduled_for')->dateTime('Y-m-d H:i')->placeholder('—')->sortable(),
                TextColumn::make('generation_provider')->badge()->placeholder('—'),
                TextColumn::make('generated_at')->dateTime('Y-m-d H:i')->placeholder('—'),
                TextColumn::make('published_at')->dateTime('Y-m-d H:i')->placeholder('—'),
                TextColumn::make('link_comment_posted_at')->dateTime('Y-m-d H:i')->placeholder('—')->toggleable(),
                TextColumn::make('error_message')->limit(60)->tooltip(fn ($state): ?string => $state)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('link_comment_error')->limit(60)->tooltip(fn ($state): ?string => $state)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    FacebookPost::STATUS_PENDING_GENERATION => 'Waiting for generation',
                    FacebookPost::STATUS_GENERATING => 'Generating',
                    FacebookPost::STATUS_DRAFT => 'Draft',
                    FacebookPost::STATUS_GENERATED => 'Ready',
                    FacebookPost::STATUS_PUBLISHING => 'Publishing',
                    FacebookPost::STATUS_PUBLISHED => 'Published',
                    FacebookPost::STATUS_FAILED => 'Failed',
                ]),
                SelectFilter::make('source')->options([
                    FacebookPost::SOURCE_AUTOMATION => 'Automation',
                    FacebookPost::SOURCE_MANUAL => 'Manual',
                ]),
            ])
            ->recordActions([
                Action::make('generate')
                    ->label('Generate')
                    ->icon('heroicon-o-sparkles')
                    ->color('info')
                    ->visible(fn (FacebookPost $record): bool => $record->canBeGenerated())
                    ->requiresConfirmation()
                    ->action(function (FacebookPost $record): void {
                        $record->update([
                            'status' => FacebookPost::STATUS_PENDING_GENERATION,
                            'error_message' => null,
                        ]);
                        PrepareFacebookPostJob::dispatch($record->id);
                        Notification::make()->title('Post queued for generation')->success()->send();
                    }),
                Action::make('publish')
                    ->label('Publish now')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (FacebookPost $record): bool => $record->canBePublished())
                    ->requiresConfirmation()
                    ->action(function (FacebookPost $record): void {
                        $record->update([
                            'status' => FacebookPost::STATUS_GENERATED,
                            'scheduled_for' => now(),
                            'error_message' => null,
                        ]);
                        PublishFacebookPostJob::dispatch($record->id);
                        Notification::make()->title('Post queued for Facebook')->success()->send();
                    }),
                Action::make('link_comment')
                    ->label('Post link comment')
                    ->icon('heroicon-o-link')
                    ->color('info')
                    ->visible(fn (FacebookPost $record): bool => filled($record->facebook_post_id) && blank($record->facebook_link_comment_id))
                    ->action(function (FacebookPost $record): void {
                        PostFacebookLinkCommentJob::dispatch($record->id);
                        Notification::make()->title('Link comment queued')->success()->send();
                    }),
                Action::make('open_facebook')
                    ->label('Open')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (FacebookPost $record): ?string => $record->facebook_permalink_url)
                    ->openUrlInNewTab()
                    ->visible(fn (FacebookPost $record): bool => filled($record->facebook_permalink_url)),
                EditAction::make(),
                DeleteAction::make()->visible(fn (FacebookPost $record): bool => blank($record->facebook_post_id)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFacebookPosts::route('/'),
            'create' => Pages\CreateFacebookPost::route('/create'),
            'edit' => Pages\EditFacebookPost::route('/{record}/edit'),
        ];
    }
}
