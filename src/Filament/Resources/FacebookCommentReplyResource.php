<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources;

use BackedEnum;
use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookCommentReplyResource\Pages;
use Fenixthelord\FacebookAutomation\Models\FacebookCommentReply;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class FacebookCommentReplyResource extends Resource
{
    protected static ?string $model = FacebookCommentReply::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    protected static string|UnitEnum|null $navigationGroup = 'Facebook Automation';

    protected static ?string $navigationLabel = 'Reply Log';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('sender_name')->searchable()->placeholder('—'),
                TextColumn::make('comment_message')->limit(45)->tooltip(fn ($state): ?string => $state),
                TextColumn::make('post_id')->copyable()->limit(28),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'sent' => 'success',
                    'partial' => 'warning',
                    'failed' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('private_sent_at')->dateTime('Y-m-d H:i')->placeholder('—'),
                TextColumn::make('public_sent_at')->dateTime('Y-m-d H:i')->placeholder('—'),
                TextColumn::make('error_message')->limit(60)->tooltip(fn ($state): ?string => $state)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'private_sent' => 'Private sent',
                    'partial' => 'Partial',
                    'sent' => 'Sent',
                    'failed' => 'Failed',
                ]),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFacebookCommentReplies::route('/'),
        ];
    }
}
