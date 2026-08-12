<?php

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Filament\Widgets\Widget;
use Livewire\Attributes\On;

class RecentActivityWidget extends Widget
{
    protected static string $view = 'facebook-automation::widgets.recent-activity';
    protected int|string|array $columnSpan = 1;
    protected static ?int $sort = 5;
    public ?int $selectedPage = null;

    #[On('page-selected')]
    public function updatePage($pageId): void { $this->selectedPage = $pageId; }

    public function getRecentPosts()
    {
        return \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPost::query()
            ->when($this->selectedPage, fn ($q) => $q->where('page_id', $this->selectedPage))
            ->latest('published_at')->limit(5)->get();
    }
}
