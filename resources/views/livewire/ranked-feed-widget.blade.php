<div class="border-t-[3px] border-[#0a6b3d] pt-2.5">
    {{-- Header with Tabs --}}
    <div class="mb-2 flex items-baseline justify-between border-b border-[#e3e8e5] pb-2 dark:border-slate-800">
        <div class="flex items-center gap-4 text-sm font-bold">
            <button type="button" wire:click="switchTab('latest')"
                    class="{{ $activeTab === 'latest' ? 'text-[#0a6b3d] dark:text-emerald-400' : 'text-[#5b6670] hover:text-[#14181b] dark:text-slate-400' }}">
                {{ $locale === 'bn' ? 'সর্বশেষ' : 'Latest' }}
            </button>
            <button type="button" wire:click="switchTab('most_read')"
                    class="{{ $activeTab === 'most_read' ? 'text-[#0a6b3d] dark:text-emerald-400' : 'text-[#5b6670] hover:text-[#14181b] dark:text-slate-400' }}">
                {{ $locale === 'bn' ? 'পঠিত' : 'Most Read' }}
            </button>
            <button type="button" wire:click="switchTab('featured')"
                    class="{{ $activeTab === 'featured' ? 'text-[#0a6b3d] dark:text-emerald-400' : 'text-[#5b6670] hover:text-[#14181b] dark:text-slate-400' }}">
                {{ $locale === 'bn' ? 'আলোচিত' : 'Featured' }}
            </button>
        </div>
        <a href="{{ $locale === 'en' ? route('en.latest') : route('bn.latest') }}" class="text-[13px] font-semibold text-[#c8102e] hover:underline">
            {{ $locale === 'bn' ? 'সব দেখুন' : 'View All' }}
        </a>
    </div>

    {{-- Clean 1fr 104px Editorial List --}}
    <div class="divide-y divide-[#e3e8e5] dark:divide-slate-800">
        @forelse ($stories as $story)
            <article class="grid grid-cols-[1fr_104px] items-start gap-3.5 py-3.5">
                <div class="min-w-0">
                    @if ($story->kicker || $story->category)
                        <div class="text-xs font-bold text-[#c8102e]">
                            {{ $story->kicker ?: $story->category?->label($locale) }}
                        </div>
                    @endif
                    <a href="{{ $story->localizedUrl() }}" class="font-editorial mt-0.5 line-clamp-2 block text-[16px] font-bold leading-snug text-[#14181b] hover:text-[#0a6b3d] dark:text-slate-100 dark:hover:text-emerald-400">
                        {{ $story->title }}
                    </a>
                    <div class="mt-1 text-xs text-[#5b6670] dark:text-slate-400">
                        {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                    </div>
                </div>
                <a href="{{ $story->localizedUrl() }}" class="block overflow-hidden rounded-md bg-[#cfe3d8]">
                    <img src="{{ $story->imageUrl() }}" alt="{{ $story->image_alt ?: $story->title }}" class="h-[72px] w-[104px] object-cover transition hover:scale-105" loading="lazy">
                </a>
            </article>
        @empty
            <div class="py-6 text-center text-xs text-[#5b6670]">
                {{ $locale === 'bn' ? 'কোনো সংবাদ পাওয়া যায়নি।' : 'No stories found.' }}
            </div>
        @endforelse
    </div>
</div>
