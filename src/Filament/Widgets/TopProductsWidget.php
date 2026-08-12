<?php

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Livewire\Attributes\On;

class TopProductsWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 1;
    protected static ?int $sort = 3;
    protected static ?string $heading = 'Top Performing Posts';
    public ?int $selectedPage = null;

    #[On('page-selected')]
    public function updatePage($pageId): void { $this->selectedPage = $pageId; }

    public function table(Table $table): Table
    {
        return $table->query(
            \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost::query()
                ->when($this->selectedPage, fn ($q) => $q->where('page_id', $this->selectedPage))
                ->where('published_at', '>=', now()->subDays(30))
                ->orderByRaw('(likes_count + comments_count + shares_count) / NULLIF(reach_count, 0) DESC')
        )->columns([
            Tables\Columns\TextColumn::make('content')->limit(25)->tooltip(fn ($record) => $record->content)->searchable(),
            Tables\Columns\TextColumn::make('reach_count')->numeric()->sortable()->icon('heroicon-m-eye'),
            Tables\Columns\TextColumn::make('engagementRate')->label('Eng. Rate')->suffix('%')->numeric(2)->color(fn ($state) => $state > 5 ? 'success' : 'warning'),
            Tables\Columns\TextColumn::make('published_at')->since()->sortable()->size('sm'),
        ])->paginated([5]);
    }
}
