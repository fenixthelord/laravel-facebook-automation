<x-filament-widgets::widget>
    <x-filament::section heading="Page Comparison">
        <div class="space-y-6">
            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Page A</label>
                    <select wire:model.live="pageA" class="block w-48 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm">
                        @foreach($this->getPages() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="font-bold">VS</div>
                <div>
                    <label class="block text-sm font-medium mb-1">Page B</label>
                    <select wire:model.live="pageB" class="block w-48 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm">
                        @foreach($this->getPages() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Period</label>
                    <select wire:model.live="days" class="block w-32 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm">
                        <option value="7">7 Days</option>
                        <option value="30">30 Days</option>
                        <option value="90">90 Days</option>
                    </select>
                </div>
            </div>

            @php $data = $this->getComparisonData(); @endphp

            @if(!empty($data))
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach($data['differences'] as $metric => $diff)
                        @php
                            $labels = [
                                'total_posts' => 'Total Posts',
                                'audience_volume' => 'Audience Volume',
                                'avg_engagement_rate' => 'Post Engagement Rate',
                                'total_reactions' => 'Total Reactions',
                                'response_rate' => 'Messaging Response Rate',
                                'followers_growth' => 'New Followers',
                            ];
                        @endphp
                        <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $labels[$metric] ?? $metric }}</div>
                            <div class="mt-2 flex items-center justify-between">
                                <div class="text-lg font-bold">
                                    {{ $diff['winner'] === 'A' ? $data['pageA']['name'] : ($diff['winner'] === 'B' ? $data['pageB']['name'] : 'Tie') }}
                                </div>
                                <div class="text-sm">{{ $diff['percent'] > 0 ? '+' : '' }}{{ $diff['percent'] }}%</div>
                            </div>
                            <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                                <div>{{ $data['pageA']['name'] }}: {{ number_format($data['pageA']['stats'][$metric] ?? 0, 2) }}</div>
                                <div class="text-right">{{ $data['pageB']['name'] }}: {{ number_format($data['pageB']['stats'][$metric] ?? 0, 2) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-gray-500">Select two pages to compare</div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
