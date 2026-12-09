<!DOCTYPE html>
<html lang="{{ $locale === 'bn' ? 'bn' : 'en' }}" x-data="{ dark: localStorage.getItem('bnm_dark') === '1', megaMenu: false, searchOpen: false }" x-bind:class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/bnm-logo.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/bnm-logo.jpg') }}">
    <title>@yield('title', $locale === 'bn' ? 'বাংলাদেশ নিউজ মিডিয়া | তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!' : 'Bangladesh News Media | Information, Knowledge & Entertainment')</title>
    <meta name="description" content="@yield('meta_description', $locale === 'bn' ? 'বাংলাদেশ নিউজ মিডিয়া (বিএনএম) — সত্যের সন্ধানে, দেশের সেবায়। বাংলাদেশ, নারায়ণগঞ্জ, বিশ্ব, অর্থনীতি, খেলা ও বিনোদনের সর্বশেষ সংবাদ।' : 'Bangladesh News Media (BNM) — Trusted news, knowledge, and video stories from Bangladesh and Narayanganj.')">

    {{-- Open Graph & Twitter --}}
    <meta property="og:site_name" content="Bangladesh News Media">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', 'Bangladesh News Media')">
    <meta property="og:description" content="@yield('og_description', 'তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!')">
    <meta property="og:image" content="@yield('og_image', asset('images/bnm-placeholder.svg'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    <link rel="alternate" hreflang="bn" href="{{ $locale === 'bn' ? url()->current() : ($switchUrl ?? route('bn.home')) }}">
    <link rel="alternate" hreflang="en" href="{{ $locale === 'en' ? url()->current() : ($switchUrl ?? route('en.home')) }}">
    <link rel="alternate" type="application/rss+xml" title="BNM RSS" href="{{ $locale === 'en' ? route('en.rss') : route('bn.rss') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @if ($googleVerification = \App\Models\AiNewsSetting::getValue('google_site_verification'))
        <meta name="google-site-verification" content="{{ $googleVerification }}">
    @endif
    @if ($adsenseClient = \App\Models\AiNewsSetting::getValue('adsense_client_id'))
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adsenseClient }}" crossorigin="anonymous"></script>
    @endif
    @if (\App\Models\AiNewsSetting::getValue('onesignal_enabled', '0') === '1' && ($oneSignalAppId = \App\Models\AiNewsSetting::getValue('onesignal_app_id')))
        <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
        <script>
            window.OneSignalDeferred = window.OneSignalDeferred || [];
            OneSignalDeferred.push(async function(OneSignal) {
                await OneSignal.init({ appId: @js($oneSignalAppId) });
            });
        </script>
    @endif
    @stack('head')
</head>
<body class="min-h-screen bg-white text-gray-900 transition-colors duration-200 dark:bg-slate-950 dark:text-slate-100">
    {{-- Top Utility & Brand Header (Row 1) --}}
    <header class="border-b border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-950">
        <div class="mx-auto max-w-7xl px-4">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 py-3 dark:border-slate-800/80">
                <a href="{{ $locale === 'en' ? route('en.home') : route('bn.home') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/bnm-logo.jpg') }}" alt="Bangladesh News Media" class="h-12 w-12 rounded-full border border-emerald-700/20 bg-white p-0.5 shadow-sm">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xl font-extrabold tracking-tight text-emerald-800 dark:text-emerald-400 sm:text-2xl">
                                {{ $locale === 'bn' ? 'বাংলাদেশ নিউজ মিডিয়া' : 'Bangladesh News Media' }}
                            </span>
                            <span class="rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">BNM</span>
                        </div>
                        <p class="text-xs font-medium text-gray-500 dark:text-slate-400">
                            {{ \App\Support\BanglaHelper::headerDate($locale) }} · {{ $locale === 'bn' ? 'সত্যের সন্ধানে · দেশের সেবায়' : 'In Search of Truth · Serving the Nation' }}
                        </p>
                    </div>
                </a>

                {{-- Top-right 3 Multimedia Teasers (visible on desktop) --}}
                @isset($videoTeasers)
                    @if ($videoTeasers->isNotEmpty())
                        <div class="hidden items-center gap-4 lg:flex">
                            @foreach ($videoTeasers->take(3) as $teaser)
                                <a href="{{ $teaser->localizedUrl() }}" class="group flex max-w-[210px] items-center gap-2.5 border-l border-gray-200 pl-3 first:border-l-0 first:pl-0 dark:border-slate-800">
                                    <div class="relative h-11 w-16 shrink-0 overflow-hidden rounded bg-gray-100">
                                        <img src="{{ $teaser->imageUrl() }}" alt="{{ $teaser->title }}" class="h-full w-full object-cover transition group-hover:scale-105">
                                        <span class="absolute bottom-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-600 text-[9px] text-white">▶</span>
                                    </div>
                                    <span class="line-clamp-2 text-xs font-semibold leading-snug text-gray-800 group-hover:text-emerald-700 dark:text-slate-200 dark:group-hover:text-emerald-400">
                                        {{ $teaser->title }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endisset
            </div>

            {{-- Primary Navigation Bar (Row 2) --}}
            <div class="flex items-center justify-between gap-2 py-2.5">
                <nav aria-label="Primary Navigation" class="flex items-center gap-4 overflow-x-auto whitespace-nowrap text-sm font-semibold scrollbar-none">
                    <a href="{{ $locale === 'en' ? route('en.latest') : route('bn.latest') }}"
                       class="{{ request()->routeIs('*.latest') ? 'text-red-600' : 'text-gray-800 hover:text-emerald-700 dark:text-slate-200 dark:hover:text-emerald-400' }}">
                        {{ $locale === 'bn' ? 'সর্বশেষ' : 'Latest' }}
                    </a>
                    @foreach ($navCategories as $navCat)
                        <a href="{{ $locale === 'en' ? route('en.category', $navCat->slug) : route('bn.category', $navCat->slug) }}"
                           class="{{ (isset($activeCategory) && $activeCategory->id === $navCat->id) ? 'text-red-600' : 'text-gray-800 hover:text-emerald-700 dark:text-slate-200 dark:hover:text-emerald-400' }}">
                            {{ $navCat->label($locale) }}
                        </a>
                    @endforeach
                </nav>

                {{-- Right Utility Cluster --}}
                <div class="flex shrink-0 items-center gap-2 border-l border-gray-200 pl-3 dark:border-slate-800">
                    <button type="button" @click="searchOpen = !searchOpen"
                            class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            aria-label="Search">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z"/></svg>
                        <span class="hidden sm:inline">{{ $locale === 'bn' ? 'খুঁজুন' : 'Search' }}</span>
                    </button>

                    <button type="button"
                            @click="dark = !dark; localStorage.setItem('bnm_dark', dark ? '1' : '0')"
                            class="rounded px-2 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            title="Toggle Dark Mode">
                        <span x-show="!dark">🌙</span>
                        <span x-show="dark" x-cloak>☀️</span>
                    </button>

                    <a href="{{ $switchUrl ?? ($locale === 'bn' ? route('en.home') : route('bn.home')) }}"
                       class="rounded border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300">
                        {{ $locale === 'bn' ? 'Eng' : 'বাংলা' }}
                    </a>

                    <button type="button" @click="megaMenu = true"
                            class="rounded p-1.5 text-gray-800 hover:bg-gray-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            aria-label="Open menu">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>
            </div>

            {{-- Inline Search Bar --}}
            <div x-show="searchOpen" x-cloak x-transition class="border-t border-gray-100 py-3 dark:border-slate-800">
                <form action="{{ $locale === 'en' ? route('en.search') : route('bn.search') }}" method="GET" class="flex gap-2">
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="{{ $locale === 'bn' ? 'সংবাদ, বিষয় বা শিরোনাম খুঁজুন...' : 'Search news, topics, or headlines...' }}"
                           class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none dark:border-slate-700 dark:bg-slate-900">
                    <button type="submit" class="rounded bg-emerald-700 px-5 py-2 text-sm font-bold text-white hover:bg-emerald-800">
                        {{ $locale === 'bn' ? 'খুঁজুন' : 'Search' }}
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- Full-Screen Mega-Menu Drawer --}}
    <div x-show="megaMenu" x-cloak x-transition.opacity class="fixed inset-0 z-50 overflow-y-auto bg-white/98 backdrop-blur dark:bg-slate-950/98">
        <div class="mx-auto max-w-6xl px-4 py-6">
            <div class="flex items-center justify-between border-b border-gray-200 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/bnm-logo.jpg') }}" alt="BNM" class="h-10 w-10 rounded-full">
                    <div>
                        <div class="text-lg font-bold text-emerald-800 dark:text-emerald-400">Bangladesh News Media</div>
                        <div class="text-xs text-gray-500">তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!</div>
                    </div>
                </div>
                <button type="button" @click="megaMenu = false" class="rounded-full border border-gray-300 px-3 py-1.5 text-sm font-bold hover:bg-gray-100 dark:border-slate-700 dark:hover:bg-slate-800">
                    ✕ {{ $locale === 'bn' ? 'বন্ধ করুন' : 'Close' }}
                </button>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-8 md:grid-cols-12">
                <div class="md:col-span-8">
                    <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-gray-400">{{ $locale === 'bn' ? 'সকল বিভাগ' : 'All Sections' }}</h3>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <a href="{{ $locale === 'en' ? route('en.home') : route('bn.home') }}" class="flex items-center justify-between rounded border border-gray-100 p-3 font-semibold hover:border-emerald-600 hover:text-emerald-700 dark:border-slate-800">
                            <span>{{ $locale === 'bn' ? 'প্রচ্ছদ' : 'Home' }}</span><span class="text-red-600">›</span>
                        </a>
                        <a href="{{ $locale === 'en' ? route('en.latest') : route('bn.latest') }}" class="flex items-center justify-between rounded border border-gray-100 p-3 font-semibold hover:border-emerald-600 hover:text-emerald-700 dark:border-slate-800">
                            <span>{{ $locale === 'bn' ? 'সর্বশেষ' : 'Latest' }}</span><span class="text-red-600">›</span>
                        </a>
                        @foreach ($allCategories as $cat)
                            <a href="{{ $locale === 'en' ? route('en.category', $cat->slug) : route('bn.category', $cat->slug) }}"
                               class="flex items-center justify-between rounded border border-gray-100 p-3 font-semibold hover:border-emerald-600 hover:text-emerald-700 dark:border-slate-800">
                                <span>{{ $cat->label($locale) }}</span><span class="text-red-600">›</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-5 border-t border-gray-200 pt-5 md:col-span-4 md:border-l md:border-t-0 md:pl-6 md:pt-0 dark:border-slate-800">
                    <div>
                        <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-400">{{ $locale === 'bn' ? 'অনুসরণ করুন' : 'Follow Us' }}</h3>
                        <div class="flex flex-wrap gap-2 text-xs font-semibold">
                            <a href="https://www.facebook.com/bangladeshnewsmediaofficial" target="_blank" rel="noopener" class="rounded bg-blue-600 px-3 py-1.5 text-white">Facebook (61K+)</a>
                            <a href="https://www.youtube.com/@bangladeshnewsmedia" target="_blank" rel="noopener" class="rounded bg-red-600 px-3 py-1.5 text-white">YouTube</a>
                            <a href="https://www.tiktok.com/@bangladeshnewsmed" target="_blank" rel="noopener" class="rounded bg-gray-900 px-3 py-1.5 text-white">TikTok</a>
                            <a href="https://www.instagram.com/bangladeshnewsmedia365" target="_blank" rel="noopener" class="rounded bg-pink-600 px-3 py-1.5 text-white">Instagram</a>
                            <a href="https://twitter.com/BDnewsmedia365" target="_blank" rel="noopener" class="rounded bg-sky-500 px-3 py-1.5 text-white">X / Twitter</a>
                        </div>
                    </div>

                    <div class="rounded-lg bg-emerald-50 p-4 dark:bg-emerald-950/40">
                        <div class="text-sm font-bold text-emerald-900 dark:text-emerald-300">BNM Newsroom CMS</div>
                        <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-400">Editorial team &amp; Facebook Photocard Studio access.</p>
                        <a href="/admin" class="mt-3 inline-block rounded bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-800">
                            Open Newsroom Admin →
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <main>
        @yield('content')
    </main>

    {{-- Broadsheet Footer --}}
    <footer class="mt-12 border-t-2 border-emerald-800 bg-gray-50 py-10 text-sm text-gray-600 dark:border-emerald-700 dark:bg-slate-900 dark:text-slate-300">
        <div class="mx-auto max-w-7xl px-4">
            <div class="grid grid-cols-1 gap-8 border-b border-gray-200 pb-8 md:grid-cols-12 dark:border-slate-800">
                <div class="md:col-span-5">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/bnm-logo.jpg') }}" alt="BNM" class="h-11 w-11 rounded-full bg-white p-0.5 shadow-sm">
                        <div>
                            <div class="text-lg font-extrabold text-emerald-800 dark:text-emerald-400">Bangladesh News Media</div>
                            <div class="text-xs text-gray-500 dark:text-slate-400">তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!</div>
                        </div>
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-gray-500 dark:text-slate-400">
                        {{ $locale === 'bn'
                            ? 'কার্যালয়: নারায়ণগঞ্জ, বাংলাদেশ · ইমেইল: bangladeshnewsmedia365@gmail.com'
                            : 'Office: Narayanganj, Bangladesh · Email: bangladeshnewsmedia365@gmail.com' }}
                    </p>
                </div>

                <div class="md:col-span-4">
                    <div class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-400">{{ $locale === 'bn' ? 'বিভাগসমূহ' : 'Sections' }}</div>
                    <div class="grid grid-cols-2 gap-1.5 text-xs font-medium">
                        @foreach ($allCategories->take(8) as $cat)
                            <a href="{{ $locale === 'en' ? route('en.category', $cat->slug) : route('bn.category', $cat->slug) }}" class="hover:text-emerald-700 dark:hover:text-emerald-400">
                                {{ $cat->label($locale) }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="md:col-span-3">
                    <div class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-400">{{ $locale === 'bn' ? 'সংযুক্ত থাকুন ও নীতিমালা' : 'Connect & Policies' }}</div>
                    <ul class="space-y-1.5 text-xs">
                        <li><a href="{{ $locale === 'en' ? route('en.pages.about') : route('bn.pages.about') }}" class="hover:text-emerald-700">{{ $locale === 'bn' ? 'আমাদের সম্পর্কে' : 'About Us' }}</a></li>
                        <li><a href="{{ $locale === 'en' ? route('en.pages.contact') : route('bn.pages.contact') }}" class="hover:text-emerald-700">{{ $locale === 'bn' ? 'যোগাযোগ' : 'Contact Us' }}</a></li>
                        <li><a href="{{ $locale === 'en' ? route('en.pages.advertise') : route('bn.pages.advertise') }}" class="hover:text-emerald-700">{{ $locale === 'bn' ? 'বিজ্ঞাপন' : 'Advertise With Us' }}</a></li>
                        <li><a href="{{ $locale === 'en' ? route('en.pages.privacy') : route('bn.pages.privacy') }}" class="hover:text-emerald-700">{{ $locale === 'bn' ? 'গোপনীয়তা নীতি' : 'Privacy Policy' }}</a></li>
                        <li><a href="https://www.facebook.com/bangladeshnewsmediaofficial" target="_blank" rel="noopener" class="hover:text-emerald-700">Facebook (@bangladeshnewsmediaofficial)</a></li>
                        <li><a href="{{ $locale === 'en' ? route('en.rss') : route('bn.rss') }}" class="hover:text-emerald-700">RSS Feed</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-6 flex flex-col items-center justify-between gap-2 text-xs text-gray-500 sm:flex-row dark:text-slate-400">
                <p>© {{ date('Y') }} Bangladesh News Media (bangladeshnewsmedia.net). All rights reserved.</p>
                <p>{{ $locale === 'bn' ? 'সত্যের সন্ধানে · দেশের সেবায়' : 'In Search of Truth · Serving the Nation' }}</p>
            </div>
        </div>
    </footer>

    @livewireScripts
    @stack('scripts')
</body>
</html>
