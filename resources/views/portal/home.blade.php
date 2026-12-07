@extends('layouts.portal')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-4">
        {{-- Breaking Ticker (only shown when breaking articles exist) --}}
        @if ($breakingStories->isNotEmpty())
            <div class="mb-4 flex items-center gap-3 overflow-hidden rounded border border-red-200 bg-red-50 px-3 py-2 text-sm dark:border-red-900/60 dark:bg-red-950/40">
                <span class="shrink-0 rounded bg-red-600 px-2 py-0.5 text-xs font-extrabold uppercase text-white">
                    {{ $locale === 'bn' ? 'ব্রেকিং' : 'BREAKING' }}
                </span>
                <div class="flex items-center gap-6 overflow-x-auto overflow-y-hidden whitespace-nowrap font-semibold text-red-900 dark:text-red-200">
                    @foreach ($breakingStories as $item)
                        <a href="{{ $item->localizedUrl() }}" class="hover:underline">• {{ $item->title }}</a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Top Leaderboard Ad --}}
        @if ($headerAd)
            <div class="mb-4">
                <x-ad-slot :ad="$headerAd" zone="header_banner" />
            </div>
        @endif

        {{-- Trending Topic Strip (আলোচিত বিষয়) --}}
        @if ($trendingTags->isNotEmpty())
            <div class="mb-5 flex flex-wrap items-center gap-2 border-y border-gray-200 py-2.5 text-xs dark:border-slate-800">
                <span class="font-bold text-red-600">
                    {{ $locale === 'bn' ? 'আলোচিত বিষয়:' : 'Trending:' }}
                </span>
                @foreach ($trendingTags as $tag)
                    <a href="{{ $locale === 'en' ? route('en.tag', $tag->slug) : route('bn.tag', $tag->slug) }}"
                       class="rounded-full border border-gray-200 bg-gray-50 px-3 py-1 font-medium text-gray-700 hover:border-emerald-700 hover:text-emerald-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        {{ $tag->label($locale) }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Prothom Alo-Inspired 4-Column Newspaper Grid --}}
        <section class="grid grid-cols-1 gap-6 border-b border-gray-200 pb-8 lg:grid-cols-12 dark:border-slate-800">
            {{-- Left Column (1/4 = 3 cols) --}}
            <div class="space-y-4 divide-y divide-gray-200 lg:col-span-3 lg:border-r lg:border-gray-200 lg:pr-5 dark:divide-slate-800 dark:lg:border-slate-800">
                @foreach ($heroLeft as $story)
                    <article class="pt-4 first:pt-0">
                        <a href="{{ $story->localizedUrl() }}" class="group flex items-start gap-3">
                            <div class="min-w-0 flex-1">
                                <h3 class="text-base font-bold leading-snug text-gray-900 group-hover:text-emerald-700 dark:text-slate-100 dark:group-hover:text-emerald-400">
                                    @if ($story->kicker)
                                        <span class="text-red-600">{{ $story->kicker }} • </span>
                                    @endif
                                    {{ $story->title }}
                                </h3>
                            </div>
                            <img src="{{ $story->imageUrl() }}" alt="{{ $story->title }}" class="h-16 w-24 shrink-0 rounded object-cover" loading="lazy">
                        </a>
                        @if ($story->excerpt)
                            <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-gray-600 dark:text-slate-400">
                                {{ $story->excerpt }}
                            </p>
                        @endif
                        <div class="mt-1.5 text-[11px] text-gray-400">
                            {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Center Lead + Sub-Grid (2/4 = 6 cols) --}}
            <div class="lg:col-span-6 lg:border-r lg:border-gray-200 lg:pr-5 dark:lg:border-slate-800">
                @if ($heroLead)
                    <article class="grid grid-cols-1 gap-4 border-b border-gray-200 pb-6 sm:grid-cols-12 dark:border-slate-800">
                        <a href="{{ $heroLead->localizedUrl() }}" class="group sm:col-span-7">
                            <div class="aspect-video overflow-hidden rounded bg-gray-100">
                                <img src="{{ $heroLead->imageUrl() }}" alt="{{ $heroLead->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            </div>
                            @if ($heroLead->featured_image_caption)
                                <p class="mt-1.5 text-[11px] text-gray-500 dark:text-slate-400">{{ $heroLead->featured_image_caption }}</p>
                            @endif
                        </a>
                        <div class="flex flex-col justify-between sm:col-span-5">
                            <div>
                                @if ($heroLead->kicker)
                                    <span class="text-xs font-bold text-red-600">{{ $heroLead->kicker }}</span>
                                @endif
                                <h1 class="mt-1 text-xl font-extrabold leading-snug text-gray-900 hover:text-emerald-700 sm:text-2xl dark:text-white dark:hover:text-emerald-400">
                                    <a href="{{ $heroLead->localizedUrl() }}">{{ $heroLead->title }}</a>
                                </h1>
                                @if ($heroLead->excerpt)
                                    <p class="mt-2.5 line-clamp-4 text-sm leading-relaxed text-gray-600 dark:text-slate-300">
                                        {{ $heroLead->excerpt }}
                                    </p>
                                @endif
                            </div>
                            <div class="mt-3 text-xs text-gray-500 dark:text-slate-400">
                                {{ $heroLead->category?->label($locale) }} · {{ \App\Support\BanglaHelper::relativeTime($heroLead->published_at, $locale) }}
                            </div>
                        </div>
                    </article>
                @endif

                {{-- Sub-grid 2-column / 3-column --}}
                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach ($heroSub as $story)
                        <article class="group border-b border-gray-100 pb-4 dark:border-slate-800">
                            <a href="{{ $story->localizedUrl() }}" class="block">
                                <div class="aspect-video overflow-hidden rounded bg-gray-100">
                                    <img src="{{ $story->imageUrl() }}" alt="{{ $story->title }}" class="h-full w-full object-cover transition group-hover:scale-105" loading="lazy">
                                </div>
                                <h3 class="mt-2.5 text-base font-bold leading-snug text-gray-900 group-hover:text-emerald-700 dark:text-slate-100 dark:group-hover:text-emerald-400">
                                    @if ($story->kicker)
                                        <span class="text-red-600">{{ $story->kicker }} • </span>
                                    @endif
                                    {{ $story->title }}
                                </h3>
                            </a>
                            <div class="mt-1.5 text-[11px] text-gray-400">
                                {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            {{-- Right Rail (1/4 = 3 cols) --}}
            <div class="space-y-5 lg:col-span-3">
                <x-ad-slot :ad="$sidebarAd" zone="sidebar_top" />

                <div class="border-t-2 border-emerald-700 pt-3">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-emerald-800 dark:text-emerald-400">
                            {{ $locale === 'bn' ? 'মতামত ও বিশেষ' : 'Opinion & Analysis' }}
                        </h2>
                        <a href="{{ $locale === 'en' ? route('en.category', 'opinion') : route('bn.category', 'opinion') }}" class="text-xs font-semibold text-red-600 hover:underline">
                            {{ $locale === 'bn' ? 'আরও ›' : 'More ›' }}
                        </a>
                    </div>
                    <div class="divide-y divide-gray-200 dark:divide-slate-800">
                        @foreach ($opinionRail as $story)
                            <article class="py-3 first:pt-0">
                                <a href="{{ $story->localizedUrl() }}" class="group flex items-start gap-3">
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-sm font-bold leading-snug text-gray-900 group-hover:text-emerald-700 dark:text-slate-100">
                                            @if ($story->kicker)
                                                <span class="text-red-600">{{ $story->kicker }} • </span>
                                            @endif
                                            {{ $story->title }}
                                        </h3>
                                        <div class="mt-1 text-[11px] text-gray-400">
                                            {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                                        </div>
                                    </div>
                                    <img src="{{ $story->imageUrl() }}" alt="{{ $story->title }}" class="h-14 w-20 shrink-0 rounded object-cover" loading="lazy">
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- Video & Reels Strip (Tailored to BNM's Facebook Reels & YouTube Audience) --}}
        @if ($reelsAndVideos->isNotEmpty())
            <section class="my-8 rounded-xl bg-slate-900 p-5 text-white">
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-red-600 text-xs">▶</span>
                        <h2 class="text-lg font-extrabold tracking-tight">
                            {{ $locale === 'bn' ? 'ভিডিও ও রিলস' : 'Video & Reels' }}
                        </h2>
                    </div>
                    <a href="{{ $locale === 'en' ? route('en.category', 'video') : route('bn.category', 'video') }}" class="text-xs font-bold text-emerald-400 hover:underline">
                        {{ $locale === 'bn' ? 'সব ভিডিও দেখুন ›' : 'All Videos ›' }}
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($reelsAndVideos as $video)
                        <a href="{{ $video->localizedUrl() }}" class="group overflow-hidden rounded-lg border border-slate-800 bg-slate-950 transition hover:border-emerald-500">
                            <div class="relative aspect-video overflow-hidden">
                                <img src="{{ $video->imageUrl() }}" alt="{{ $video->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
                                <span class="absolute left-2.5 top-2.5 rounded bg-red-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">
                                    {{ $video->article_type === 'reel' ? ($locale === 'bn' ? 'রিলস' : 'REEL') : ($locale === 'bn' ? 'ভিডিও' : 'VIDEO') }}
                                </span>
                                <span class="absolute inset-0 flex items-center justify-center">
                                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-black/65 text-white ring-2 ring-white/80 transition group-hover:bg-red-600">▶</span>
                                </span>
                            </div>
                            <div class="p-3.5">
                                <h3 class="line-clamp-2 text-sm font-bold leading-snug text-white group-hover:text-emerald-400">
                                    {{ $video->title }}
                                </h3>
                                <div class="mt-2 text-[11px] text-slate-400">
                                    {{ \App\Support\BanglaHelper::relativeTime($video->published_at, $locale) }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Livewire Tabbed Ranked Feed + Category Verticals --}}
        <section class="my-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <livewire:ranked-feed-widget :locale="$locale" />
            </div>

            <div class="space-y-8 lg:col-span-8">
                @foreach ($verticalSections->take(2) as $section)
                    <div class="border-t-2 border-emerald-700 pt-3">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $section->label($locale) }}</h2>
                            <a href="{{ $locale === 'en' ? route('en.category', $section->slug) : route('bn.category', $section->slug) }}" class="text-xs font-bold text-red-600 hover:underline">
                                {{ $locale === 'bn' ? 'আরও খবর ›' : 'More ›' }}
                            </a>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @foreach ($section->articles as $story)
                                <article class="group flex items-start gap-3 border-b border-gray-100 pb-3 dark:border-slate-800">
                                    <img src="{{ $story->imageUrl() }}" alt="{{ $story->title }}" class="h-20 w-28 shrink-0 rounded object-cover" loading="lazy">
                                    <div>
                                        <a href="{{ $story->localizedUrl() }}" class="line-clamp-3 text-sm font-bold leading-snug text-gray-900 group-hover:text-emerald-700 dark:text-slate-100">
                                            {{ $story->title }}
                                        </a>
                                        <div class="mt-1 text-[11px] text-gray-400">
                                            {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Remaining Category Verticals --}}
        @if ($verticalSections->count() > 2)
            <section class="grid grid-cols-1 gap-8 border-t border-gray-200 pt-8 md:grid-cols-2 dark:border-slate-800">
                @foreach ($verticalSections->skip(2) as $section)
                    <div class="border-t-2 border-gray-900 pt-3 dark:border-slate-600">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $section->label($locale) }}</h2>
                            <a href="{{ $locale === 'en' ? route('en.category', $section->slug) : route('bn.category', $section->slug) }}" class="text-xs font-bold text-red-600 hover:underline">
                                {{ $locale === 'bn' ? 'আরও ›' : 'More ›' }}
                            </a>
                        </div>
                        <div class="space-y-3 divide-y divide-gray-100 dark:divide-slate-800">
                            @foreach ($section->articles as $story)
                                <article class="pt-3 first:pt-0">
                                    <a href="{{ $story->localizedUrl() }}" class="group flex items-start gap-3">
                                        <div class="min-w-0 flex-1">
                                            <h3 class="text-sm font-bold leading-snug text-gray-900 group-hover:text-emerald-700 dark:text-slate-100">
                                                {{ $story->title }}
                                            </h3>
                                            <div class="mt-1 text-[11px] text-gray-400">
                                                {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                                            </div>
                                        </div>
                                        <img src="{{ $story->imageUrl() }}" alt="{{ $story->title }}" class="h-16 w-24 shrink-0 rounded object-cover" loading="lazy">
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
@endsection
