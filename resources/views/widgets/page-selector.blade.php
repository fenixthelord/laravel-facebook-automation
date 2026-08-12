<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex items-center gap-2">
                <x-heroicon-m-globe-alt class="w-5 h-5 text-primary-500"/>
                <span class="font-medium text-gray-700 dark:text-gray-200">Page:</span>
            </div>
            <select wire:model.live="selectedPage" class="block w-64 rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm">
                @foreach($this->getPages() as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
            <x-filament::button wire:click="$dispatch('page-selected', { pageId: {{ $selectedPage }} })" size="sm" icon="heroicon-m-arrow-path">Refresh Data</x-filament::button>
            <span class="text-xs text-gray-500 dark:text-gray-400 ml-auto">
                Last synced: {{ \Fenixthelord\FacebookAutomation\Models\FacebookAnalyticsPage::find($selectedPage)?->updated_at?->diffForHumans() ?? 'Never' }}
            </span>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
