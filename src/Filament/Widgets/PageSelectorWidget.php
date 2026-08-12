<?php

namespace Fenixthelord\FacebookAutomation\Filament\Widgets;

use Filament\Widgets\Widget;
use Livewire\Attributes\On;

class PageSelectorWidget extends Widget
{
    protected static string $view = 'facebook-automation::widgets.page-selector';
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 0;
    public ?int $selectedPage = null;

    public function mount(): void
    {
        $this->selectedPage = \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::where('is_active', true)->first()?->id;
        if ($this->selectedPage) $this->dispatch('page-selected', pageId: $this->selectedPage);
    }

    public function updatedSelectedPage(): void
    {
        $this->dispatch('page-selected', pageId: $this->selectedPage);
    }

    public function getPages()
    {
        return \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::where('is_active', true)->pluck('name', 'id');
    }
}
