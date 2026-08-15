<?php

declare(strict_types=1);

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost;
use Filament\Tables\Columns\TextColumn;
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
    public function updatePage($pageId): void
    {
        $this->selectedPage = is_numeric($pageId) ? (int) $pageId : null;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                FacebookAnalyticsPost::query()
                    ->when($this->selectedPage, fn ($query) => $query->where('page_id', $this->selectedPage))
                    ->where('published_at', '>=', now()->subDays(30))
                    ->orderByRaw('(
                        COALESCE(reactions_count, likes_count + love_count + wow_count + haha_count + sad_count + angry_count)
                        + comments_count + shares_count + COALESCE(clicks_count, 0)
                    ) / NULLIF(COALESCE(media_viewers_count, reach_count), 0) DESC'),
            )
            ->columns([
                TextColumn::make('content')->limit(25)->searchable(),
                TextColumn::make('media_viewers_count')->label('Media Viewers')->numeric()->placeholder('Legacy reach'),
                TextColumn::make('engagement_rate')
                    ->label('Eng. Rate')
                    ->suffix('%')
                    ->numeric(2),
                TextColumn::make('published_at')->since()->sortable(),
            ])
            ->paginated([5]);
    }
}
