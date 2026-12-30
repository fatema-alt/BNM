@extends('layouts.portal')

@section('content')
    <div class="mx-auto max-w-[1200px] px-5 pt-4">
        {{-- Live Blog Banner --}}
        @if (! empty($activeLiveBlog))
            <div class="mb-3 flex items-center justify-between gap-3 rounded-lg border border-[#c8102e]/30 bg-[#fff5f6] px-4 py-2.5 dark:bg-red-950/30">
                <div class="flex items-center gap-2.5 text-sm font-bold text-[#14181b] dark:text-red-100">
                    <span class="inline-flex items-center gap-1.5 rounded bg-[#c8102e] px-2 py-0.5 text-[11px] font-bold uppercase text-white">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-white"></span>
                        {{ $locale === 'bn' ? 'লাইভ' : 'LIVE' }}
                    </span>
                    <a href="{{ $activeLiveBlog->url() }}" class="hover:text-[#c8102e] hover:underline">{{ $activeLiveBlog->title }}</a>
                </div>
                <a href="{{ $activeLiveBlog->url() }}" class="shrink-0 text-xs font-semibold text-[#c8102e] hover:underline">
                    {{ $locale === 'bn' ? 'আপডেট দেখুন →' : 'Follow Live →' }}
                </a>
            </div>
        @endif

        {{-- Breaking Banner --}}
        @if (($breakingItems ?? collect())->isNotEmpty())
            <div class="mb-3.5 flex items-center gap-3 overflow-hidden rounded-lg bg-[#fdecee] px-3.5 py-2.5 dark:bg-red-950/40">
                <span class="shrink-0 rounded bg-[#c8102e] px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-white">
                    {{ $locale === 'bn' ? 'ব্রেকিং' : 'BREAKING' }}
                </span>
                <div class="flex items-center gap-6 overflow-x-auto overflow-y-hidden whitespace-nowrap text-sm font-semibold text-[#14181b] dark:text-red-100">
                    @foreach ($breakingItems as $item)
                        <a href="{{ $item['url'] }}" class="hover:text-[#c8102e] hover:underline">{{ $item['title'] }}</a>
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

        {{-- Trending Topic Chips --}}
        @if ($trendingTags->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2 pt-1 text-sm">
                <span class="mr-1 font-bold text-[#c8102e]">
                    {{ $locale === 'bn' ? 'আলোচিত:' : 'Trending:' }}
                </span>
                @foreach ($trendingTags as $tag)
                    <a href="{{ $locale === 'en' ? route('en.tag', $tag->slug) : route('bn.tag', $tag->slug) }}"
                       class="inline-flex min-h-[36px] items-center rounded-full border border-[#d5ddd9] bg-white px-4 text-[13px] font-semibold leading-normal text-[#14181b] transition hover:border-[#0a6b3d] hover:text-[#0a6b3d] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        {{ $tag->label($locale) }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Hero Section: 8-Col Lead Story + 4-Col Latest/Most-Read Rail --}}
        <section class="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-12">
            {{-- Lead Story (8 cols) --}}
            <div class="min-w-0 lg:col-span-8">
                @if ($heroLead)
                    @php
                        $wordCount = max(120, str_word_count(strip_tags((string) $heroLead->body)));
                        $readMins = max(1, (int) ceil($wordCount / 180));
                    @endphp
                    <article class="group">
                        <a href="{{ $heroLead->localizedUrl() }}" class="block overflow-hidden rounded-lg bg-[#cfe3d8]">
                            <img src="{{ $heroLead->imageUrl('large') }}"
                                 @if ($heroSrcset = $heroLead->imageSrcset()) srcset="{{ $heroSrcset }}" sizes="(max-width: 1024px) 100vw, 800px" @endif
                                 width="1200" height="675" fetchpriority="high" decoding="async"
                                 alt="{{ $heroLead->image_alt ?: $heroLead->mediaItem?->alt_text ?: $heroLead->title }}"
                                 class="aspect-video w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                        </a>
                        <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-[#5b6670] dark:text-slate-400">
                            <span>{{ $heroLead->featured_image_caption ?: $heroLead->mediaItem?->caption }}</span>
                            <span class="font-semibold">{{ $heroLead->photoCreditLine($locale) }}</span>
                        </div>

                        <div class="mt-3.5 text-sm font-bold text-[#c8102e]">
                            {{ $heroLead->kicker ?: $heroLead->category?->label($locale) }}
                            @if ($heroLead->dateline)
                                &middot; {{ $heroLead->dateline }}
                            @endif
                        </div>

                        <h1 class="font-editorial mt-1.5 text-3xl font-bold leading-tight text-[#14181b] sm:text-[38px] dark:text-white">
                            <a href="{{ $heroLead->localizedUrl() }}" class="hover:text-[#0a6b3d] dark:hover:text-emerald-400">
                                {{ $heroLead->title }}
                            </a>
                        </h1>

                        @if ($heroLead->excerpt)
                            <p class="mt-2.5 text-[17px] leading-relaxed text-[#3b444b] dark:text-slate-300">
                                {{ $heroLead->excerpt }}
                            </p>
                        @endif

                        <div class="mt-2 text-xs text-[#5b6670] dark:text-slate-400">
                            {{ \App\Support\BanglaHelper::relativeTime($heroLead->published_at, $locale) }}
                            &middot;
                            {{ $locale === 'bn' ? \App\Support\BanglaHelper::digits($readMins) . ' মিনিট পাঠ' : "{$readMins} min read" }}
                        </div>
                    </article>
                @endif
            </div>

            {{-- Right Rail: Interactive Latest / Most Read / Featured + Sidebar Ad --}}
            <aside class="min-w-0 space-y-6 lg:col-span-4">
                <livewire:ranked-feed-widget :locale="$locale" active-tab="latest" />

                @if ($sidebarAd)
                    <x-ad-slot :ad="$sidebarAd" zone="sidebar_top" />
                @endif
            </aside>
        </section>

        {{-- More News 4-Column Grid --}}
        @php
            $moreStories = $heroSub->merge($heroLeft)->unique('id')->take(4);
        @endphp
        @if ($moreStories->isNotEmpty())
            <section class="pt-9">
                <div class="mb-4 flex items-baseline justify-between border-t-[3px] border-[#0a6b3d] pt-2.5">
                    <h2 class="text-xl font-bold text-[#14181b] dark:text-white">
                        {{ $locale === 'bn' ? 'আরও খবর' : 'More News' }}
                    </h2>
                    <a href="{{ $locale === 'en' ? route('en.latest') : route('bn.latest') }}" class="text-sm font-semibold text-[#c8102e] hover:underline">
                        {{ $locale === 'bn' ? 'সব দেখুন' : 'View All' }}
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($moreStories as $story)
                        <article class="group">
                            <a href="{{ $story->localizedUrl() }}" class="block overflow-hidden rounded-md bg-[#cfe3d8]">
                                <img src="{{ $story->imageUrl() }}" alt="{{ $story->image_alt ?: $story->title }}"
                                     class="aspect-[16/10] w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
                            </a>
                            <div class="mt-2.5 text-xs font-bold text-[#c8102e]">
                                {{ $story->kicker ?: $story->category?->label($locale) }}
                            </div>
                            <h3 class="font-editorial mt-1 text-[17px] font-bold leading-snug text-[#14181b] group-hover:text-[#0a6b3d] dark:text-slate-100 dark:group-hover:text-emerald-400">
                                <a href="{{ $story->localizedUrl() }}">{{ $story->title }}</a>
                            </h3>
                            <div class="mt-1.5 text-xs text-[#5b6670] dark:text-slate-400">
                                {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Dark Forest Video & Reels Section --}}
    @if ($reelsAndVideos->isNotEmpty() || ($videoReels ?? collect())->isNotEmpty())
        <section class="mt-9 bg-[#0f1a15] py-8 text-white">
            <div class="mx-auto max-w-[1200px] px-5">
                <div class="mb-4 flex items-baseline justify-between">
                    <h2 class="text-[22px] font-bold tracking-tight">
                        {{ $locale === 'bn' ? 'ভিডিও ও রিলস' : 'Video & Reels' }}
                    </h2>
                    <a href="{{ $locale === 'en' ? route('en.category', 'video') : route('bn.category', 'video') }}" class="text-sm font-semibold text-[#7ee0aa] hover:underline">
                        {{ $locale === 'bn' ? 'সব ভিডিও দেখুন' : 'Watch All Videos' }}
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach (($videoReels ?? collect())->take(3) as $reel)
                        <a href="{{ $reel->url }}" target="_blank" rel="noopener" class="group block">
                            <div class="relative aspect-video overflow-hidden rounded-lg bg-[#1f3a2d]">
                                <img src="{{ $reel->thumbnail_url ?: asset('images/bnm-placeholder.svg') }}" alt="{{ $reel->title }}"
                                     class="h-full w-full object-cover opacity-85 transition duration-300 group-hover:scale-105 group-hover:opacity-100" loading="lazy">
                                <span class="absolute inset-0 flex items-center justify-center">
                                    <svg width="48" height="48" viewBox="0 0 48 48" role="img" aria-label="Play" class="drop-shadow-md transition group-hover:scale-110">
                                        <circle cx="24" cy="24" r="23" fill="#fff"/>
                                        <path d="M19 15l16 9-16 9z" fill="#0f1a15"/>
                                    </svg>
                                </span>
                            </div>
                            <h3 class="mt-2.5 line-clamp-2 text-base font-semibold leading-snug text-white group-hover:text-[#7ee0aa]">
                                {{ $reel->title }}
                            </h3>
                            <div class="mt-1 text-xs uppercase text-[#b7c4bd]">
                                {{ $reel->platform }}
                            </div>
                        </a>
                    @endforeach
                    @foreach ($reelsAndVideos->take(max(0, 3 - ($videoReels ?? collect())->count())) as $video)
                        <a href="{{ $video->localizedUrl() }}" class="group block">
                            <div class="relative aspect-video overflow-hidden rounded-lg bg-[#1f3a2d]">
                                <img src="{{ $video->imageUrl() }}" alt="{{ $video->image_alt ?: $video->title }}"
                                     class="h-full w-full object-cover opacity-85 transition duration-300 group-hover:scale-105 group-hover:opacity-100" loading="lazy">
                                <span class="absolute inset-0 flex items-center justify-center">
                                    <svg width="48" height="48" viewBox="0 0 48 48" role="img" aria-label="Play" class="drop-shadow-md transition group-hover:scale-110">
                                        <circle cx="24" cy="24" r="23" fill="#fff"/>
                                        <path d="M19 15l16 9-16 9z" fill="#0f1a15"/>
                                    </svg>
                                </span>
                            </div>
                            <h3 class="mt-2.5 line-clamp-2 text-base font-semibold leading-snug text-white group-hover:text-[#7ee0aa]">
                                {{ $video->title }}
                            </h3>
                            <div class="mt-1 text-xs text-[#b7c4bd]">
                                {{ $video->article_type === 'reel' ? ($locale === 'bn' ? 'রিলস' : 'Reel') : ($locale === 'bn' ? 'ভিডিও' : 'Video') }}
                                &middot;
                                {{ \App\Support\BanglaHelper::relativeTime($video->published_at, $locale) }}
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Multi-Column Category Verticals --}}
    <div class="mx-auto max-w-[1200px] px-5">
        @if ($verticalSections->isNotEmpty())
            <section class="grid grid-cols-1 gap-9 pt-9 md:grid-cols-2">
                @foreach ($verticalSections as $section)
                    <div>
                        <div class="mb-3.5 flex items-baseline justify-between border-t-[3px] border-[#0a6b3d] pt-2.5">
                            <h2 class="text-xl font-bold text-[#14181b] dark:text-white">{{ $section->label($locale) }}</h2>
                            <a href="{{ $locale === 'en' ? route('en.category', $section->slug) : route('bn.category', $section->slug) }}" class="text-sm font-semibold text-[#c8102e] hover:underline">
                                {{ $locale === 'bn' ? 'আরও' : 'More' }}
                            </a>
                        </div>

                        <div class="divide-y divide-[#e3e8e5] dark:divide-slate-800">
                            @foreach ($section->articles->take(3) as $story)
                                <article class="grid grid-cols-[1fr_112px] items-start gap-3.5 py-3.5">
                                    <div class="min-w-0">
                                        <a href="{{ $story->localizedUrl() }}" class="font-editorial line-clamp-2 block text-[17px] font-bold leading-snug text-[#14181b] hover:text-[#0a6b3d] dark:text-slate-100 dark:group-hover:text-emerald-400">
                                            {{ $story->title }}
                                        </a>
                                        <div class="mt-1 text-xs text-[#5b6670] dark:text-slate-400">
                                            {{ \App\Support\BanglaHelper::relativeTime($story->published_at, $locale) }}
                                        </div>
                                    </div>
                                    <a href="{{ $story->localizedUrl() }}" class="block overflow-hidden rounded-md bg-[#cfe3d8]">
                                        <img src="{{ $story->imageUrl() }}" alt="{{ $story->image_alt ?: $story->title }}" class="h-[76px] w-[112px] object-cover transition hover:scale-105" loading="lazy">
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- Read / Discussed Tabs & Reader Poll --}}
        @if (($mostRead ?? collect())->isNotEmpty() || ! empty($activePoll))
            <section class="grid grid-cols-1 gap-8 pt-9 lg:grid-cols-3" x-data="{ tab: 'read' }">
                <div class="lg:col-span-2 rounded-xl border border-[#e3e8e5] bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex items-center gap-4 border-b border-[#e3e8e5] pb-2 dark:border-slate-800">
                        <button type="button" @click="tab = 'read'"
                                :class="tab === 'read' ? 'border-b-2 border-[#0a6b3d] text-[#0a6b3d]' : 'text-[#5b6670]'"
                                class="pb-1.5 text-sm font-bold">
                            {{ $locale === 'bn' ? 'সর্বাধিক পঠিত' : 'Most Read' }}
                        </button>
                        <button type="button" @click="tab = 'discussed'"
                                :class="tab === 'discussed' ? 'border-b-2 border-[#c8102e] text-[#c8102e]' : 'text-[#5b6670]'"
                                class="pb-1.5 text-sm font-bold">
                            {{ $locale === 'bn' ? 'সর্বাধিক আলোচিত' : 'Most Discussed' }}
                        </button>
                    </div>
                    <div x-show="tab === 'read'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach (($mostRead ?? collect()) as $idx => $item)
                            <a href="{{ $item->localizedUrl() }}" class="flex items-start gap-2.5 rounded-lg p-2 hover:bg-gray-50 dark:hover:bg-slate-800">
                                <span class="text-lg font-bold text-[#0a6b3d]">{{ $idx + 1 }}.</span>
                                <span class="line-clamp-2 text-sm font-semibold text-[#14181b] dark:text-slate-100">{{ $item->title }}</span>
                            </a>
                        @endforeach
                    </div>
                    <div x-show="tab === 'discussed'" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach (($mostDiscussed ?? collect()) as $idx => $item)
                            <a href="{{ $item->localizedUrl() }}" class="flex items-start gap-2.5 rounded-lg p-2 hover:bg-gray-50 dark:hover:bg-slate-800">
                                <span class="text-lg font-bold text-[#c8102e]">{{ $idx + 1 }}.</span>
                                <span class="line-clamp-2 text-sm font-semibold text-[#14181b] dark:text-slate-100">{{ $item->title }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                @if (! empty($activePoll))
                    <div class="rounded-xl border border-[#e3e8e5] bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-2 text-xs font-bold uppercase tracking-wider text-[#0a6b3d]">
                            {{ $locale === 'bn' ? 'পাঠক জরিপ' : 'Reader Poll' }}
                        </div>
                        <h3 class="mb-3 text-base font-bold text-[#14181b] dark:text-white">{{ $activePoll->question }}</h3>
                        @if (session('poll_success'))
                            <div class="mb-3 rounded bg-emerald-50 px-3 py-2 text-xs font-semibold text-[#0a6b3d]">{{ session('poll_success') }}</div>
                        @endif
                        @php $totalVotes = max(1, (int) $activePoll->options->sum('votes_count')); @endphp
                        <form action="{{ route('polls.vote', $activePoll) }}" method="POST" class="space-y-2">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $locale }}">
                            <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                            @foreach ($activePoll->options as $opt)
                                @php $pct = (int) round(($opt->votes_count / $totalVotes) * 100); @endphp
                                <label class="block cursor-pointer rounded-lg border border-[#e3e8e5] p-2.5 text-sm hover:border-[#0a6b3d] dark:border-slate-700">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="flex items-center gap-2">
                                            <input type="radio" name="poll_option_id" value="{{ $opt->id }}" required>
                                            <span>{{ $opt->label }}</span>
                                        </span>
                                        <span class="text-xs font-semibold text-[#5b6670]">{{ $pct }}%</span>
                                    </div>
                                </label>
                            @endforeach
                            <button type="submit" class="mt-2 w-full rounded-lg bg-[#0a6b3d] py-2 text-sm font-bold text-white hover:bg-emerald-800">
                                {{ $locale === 'bn' ? 'ভোট দিন' : 'Vote' }}
                            </button>
                        </form>
                    </div>
                @endif
            </section>
        @endif

        {{-- Daily Newsletter CTA --}}
        <section class="pt-9">
            <div class="flex flex-wrap items-center justify-between gap-5 rounded-xl bg-[#e8f3ec] p-7 dark:bg-emerald-950/40">
                <div>
                    <h2 class="font-editorial text-2xl font-bold text-[#14181b] dark:text-white">
                        {{ $locale === 'bn' ? 'প্রতিদিনের সেরা খবর ইমেইলে' : 'Top Daily Stories in Your Inbox' }}
                    </h2>
                    <p class="mt-1 text-[15px] text-[#5b6670] dark:text-slate-300">
                        {{ $locale === 'bn' ? 'প্রতি সকালে পাঁচটি গুরুত্বপূর্ণ খবর পাবেন।' : 'Get the five most important stories every morning.' }}
                    </p>
                </div>

                <div class="w-full max-w-md">
                    @if (session('newsletter_success'))
                        <div class="rounded-lg border border-emerald-300 bg-white px-4 py-3 text-sm font-semibold text-[#0a6b3d]">
                            {{ session('newsletter_success') }}
                        </div>
                    @else
                        <form action="{{ route('newsletter.subscribe') }}" method="POST" class="flex flex-wrap gap-2.5">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $locale }}">
                            <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                            <label class="sr-only" for="newsletter-email">Email</label>
                            <input id="newsletter-email" type="email" name="email" required
                                   placeholder="{{ $locale === 'bn' ? 'আপনার ইমেইল' : 'Your email address' }}"
                                   class="min-h-[44px] flex-1 rounded-lg border border-[#b8cfc2] bg-white px-3.5 text-sm text-[#14181b] focus:border-[#0a6b3d] focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <button type="submit" class="min-h-[44px] rounded-lg bg-[#0a6b3d] px-5 text-[15px] font-bold text-white transition hover:bg-emerald-800">
                                {{ $locale === 'bn' ? 'সাবস্ক্রাইব' : 'Subscribe' }}
                            </button>
                        </form>
                        @error('email')
                            <p class="mt-1.5 text-xs font-semibold text-[#c8102e]">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection
