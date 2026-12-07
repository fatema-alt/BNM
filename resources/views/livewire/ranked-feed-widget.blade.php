<div class="rounded border border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    {{-- Tab Buttons --}}
    <div class="grid grid-cols-3 border-b border-gray-200 text-center text-sm font-bold dark:border-slate-800">
        <button type="button" wire:click="switchTab('latest')"
                class="py-2.5 transition {{ $activeTab === 'latest' ? 'border-b-2 border-red-600 text-red-600' : 'text-gray-600 hover:text-gray-900 dark:text-slate-400' }}">
            {{ $locale === 'bn' ? 'সর্বশেষ' : 'Latest' }}
        </button>
        <button type="button" wire:click="switchTab('most_read')"
                class="py-2.5 transition {{ $activeTab === 'most_read' ? 'border-b-2 border-red-600 text-red-600' : 'text-gray-600 hover:text-gray-900 dark:text-slate-400' }}">
            {{ $locale === 'bn' ? 'পঠিত' : 'Most Read' }}
        </button>
        <button type="button" wire:click="switchTab('featured')"
                class="py-2.5 transition {{ $activeTab === 'featured' ? 'border-b-2 border-red-600 text-red-600' : 'text-gray-600 hover:text-gray-900 dark:text-slate-400' }}">
            {{ $locale === 'bn' ? 'আলোচিত' : 'Featured' }}
        </button>
    </div>

    {{-- Ranked 1-5 List --}}
    <ol class="divide-y divide-gray-100 dark:divide-slate-800">
        @forelse ($stories as $index => $story)
            <li class="flex items-start gap-3 p-3.5 hover:bg-gray-50 dark:hover:bg-slate-800/40">
                <span class="mt-0.5 text-2xl font-extrabold leading-none text-gray-300 dark:text-slate-600">
                    {{ $locale === 'bn' ? \App\Support\BanglaHelper::digits($index + 1) : ($index + 1) }}
                </span>
                <div class="min-w-0 flex-1">
                    <a href="{{ $story->localizedUrl() }}" class="line-clamp-2 text-sm font-semibold leading-snug text-gray-900 hover:text-emerald-700 dark:text-slate-100 dark:group-hover:text-emerald-400">
                        {{ $story->title }}
                    </a>
                    <div class="mt-1 text-[11px] text-gray-500 dark:text-slate-400">
                        {{ $story->category?->label($locale) }} · {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                    </div>
                </div>
            </li>
        @empty
            <li class="p-4 text-center text-xs text-gray-500">
                {{ $locale === 'bn' ? 'কোনো সংবাদ পাওয়া যায়নি।' : 'No stories found.' }}
            </li>
        @endforelse
    </ol>
</div>
