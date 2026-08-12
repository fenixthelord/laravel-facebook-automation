<x-filament-widgets::widget>
    <x-filament::section heading="Recent Posts">
        <div class="space-y-3">
            @forelse($this->getRecentPosts() as $post)
                <div class="flex items-start gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $post->content ?? 'No content' }}</p>
                        <div class="mt-1.5 flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                            <span class="flex items-center gap-1"><x-heroicon-m-eye class="w-3.5 h-3.5"/>{{ number_format($post->reach_count) }}</span>
                            <span class="flex items-center gap-1"><x-heroicon-m-heart class="w-3.5 h-3.5"/>{{ number_format($post->likes_count) }}</span>
                            <span class="flex items-center gap-1"><x-heroicon-m-chat-bubble-left class="w-3.5 h-3.5"/>{{ number_format($post->comments_count) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">{{ $post->published_at?->diffForHumans() }}</p>
                    </div>
                    <div class="text-xs font-medium {{ $post->engagementRate() > 5 ? 'text-success-600' : 'text-warning-600' }}">{{ $post->engagementRate() }}%</div>
                </div>
            @empty
                <div class="text-center py-6"><x-heroicon-o-inbox class="w-8 h-8 mx-auto text-gray-400 mb-2"/><p class="text-sm text-gray-500">No recent posts</p></div>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
