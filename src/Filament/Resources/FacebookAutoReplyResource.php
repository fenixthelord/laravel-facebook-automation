<?php

namespace Fenixthelord\FacebookAutomation\Filament\Resources;

use BackedEnum;
use Fenixthelord\FacebookAutomation\Filament\Resources\FacebookAutoReplyResource\Pages;
use Fenixthelord\FacebookAutomation\Models\FacebookAutoReply;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FacebookAutoReplyResource extends Resource
{
    protected static ?string $model = FacebookAutoReply::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup = 'Facebook Automation';

    protected static ?string $navigationLabel = 'Auto Replies';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Matching')->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('post_id')->label('Facebook Post ID')->helperText('Leave empty for a global fallback rule.'),
                TagsInput::make('keywords')->default(['*'])->helperText('* matches every comment.'),
                TextInput::make('priority')->numeric()->integer()->default(0),
                Toggle::make('is_active')->default(true),
            ])->columns(2),
            Section::make('Messages')->schema([
                Textarea::make('private_message')->rows(10)->required()->maxLength(1900),
                Textarea::make('public_message')->rows(4)->maxLength(950)->helperText('Use {name} for the commenter name.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('priority', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('post_id')->copyable()->placeholder('Global')->limit(32),
                TextColumn::make('keywords')->formatStateUsing(fn ($state): string => implode(', ', (array) $state))->limit(30),
                TextColumn::make('priority')->sortable(),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('sent_count')->sortable(),
                TextColumn::make('last_sent_at')->dateTime('Y-m-d H:i')->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFacebookAutoReplies::route('/'),
            'create' => Pages\CreateFacebookAutoReply::route('/create'),
            'edit' => Pages\EditFacebookAutoReply::route('/{record}/edit'),
        ];
    }
}
