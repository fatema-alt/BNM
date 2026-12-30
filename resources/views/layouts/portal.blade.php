<!DOCTYPE html>
<html lang="{{ $locale === 'bn' ? 'bn' : 'en' }}" x-data="{ dark: localStorage.getItem('bnm_dark') === '1', megaMenu: false }" x-bind:class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/jpeg" href="{{ \App\Support\SiteConfig::favicon() }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\SiteConfig::favicon() }}">
    <title>@yield('title', \App\Support\SiteConfig::name($locale) . ' | ' . \App\Support\SiteConfig::tagline($locale))</title>
    <meta name="description" content="@yield('meta_description', \App\Support\SiteConfig::name($locale) . ' — ' . \App\Support\SiteConfig::tagline($locale))">

    {{-- Open Graph & Twitter --}}
    <meta property="og:site_name" content="{{ \App\Support\SiteConfig::name('en') }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', \App\Support\SiteConfig::name($locale))">
    <meta property="og:description" content="@yield('og_description', \App\Support\SiteConfig::tagline($locale))">
    <meta property="og:image" content="@yield('og_image', \App\Support\SiteConfig::defaultOgImage())">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    <link rel="alternate" hreflang="bn" href="{{ $locale === 'bn' ? url()->current() : ($switchUrl ?? route('bn.home')) }}">
    <link rel="alternate" hreflang="en" href="{{ $locale === 'en' ? url()->current() : ($switchUrl ?? route('en.home')) }}">
    <link rel="alternate" type="application/rss+xml" title="BNM RSS" href="{{ $locale === 'en' ? route('en.rss') : route('bn.rss') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;700&family=Inter:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @if ($googleVerification = \App\Models\AiNewsSetting::getValue('google_site_verification'))
        <meta name="google-site-verification" content="{{ $googleVerification }}">
    @endif
    @if ($adsenseClient = \App\Models\AiNewsSetting::getValue('adsense_client_id'))
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adsenseClient }}" crossorigin="anonymous"></script>
    @endif
    @if ($ga4Id = \App\Models\AiNewsSetting::getValue('ga4_measurement_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@js($ga4Id));</script>
    @endif
    @if ($plausibleDomain = \App\Models\AiNewsSetting::getValue('plausible_domain'))
        <script defer data-domain="{{ $plausibleDomain }}" src="https://plausible.io/js/script.js"></script>
    @endif
    @if ($metaPixelId = \App\Models\AiNewsSetting::getValue('meta_pixel_id'))
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
            n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
            document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @js($metaPixelId));
            fbq('track', 'PageView');
        </script>
        <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ urlencode($metaPixelId) }}&ev=PageView&noscript=1" alt=""/></noscript>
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
<body class="min-h-screen bg-white text-[#14181b] transition-colors duration-200 dark:bg-slate-950 dark:text-slate-100">
    {{-- Top Emerald Utility Strip --}}
    <div class="bg-[#0a6b3d] text-[13px] text-white">
        <div class="mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-2 px-5 py-2">
            <span>{{ \App\Support\BanglaHelper::headerDate($locale) }} &middot; {{ $locale === 'bn' ? 'সত্যের সন্ধানে, দেশের সেবায়' : 'In Search of Truth, Serving the Nation' }}</span>
            <div class="hidden items-center gap-4 text-xs font-medium text-emerald-50 sm:flex">
                <a href="{{ \App\Support\SiteConfig::get('facebook_url', 'https://www.facebook.com/bangladeshnewsmediaofficial') }}" target="_blank" rel="noopener" class="hover:text-white">Facebook 61K+</a>
                <a href="{{ \App\Support\SiteConfig::get('youtube_url', 'https://www.youtube.com/@bangladeshnewsmedia') }}" target="_blank" rel="noopener" class="hover:text-white">YouTube</a>
                <a href="{{ \App\Support\SiteConfig::get('tiktok_url', 'https://www.tiktok.com/@bangladeshnewsmed') }}" target="_blank" rel="noopener" class="hover:text-white">TikTok</a>
                <a href="{{ \App\Support\SiteConfig::get('instagram_url', 'https://www.instagram.com/bangladeshnewsmedia365') }}" target="_blank" rel="noopener" class="hover:text-white">Instagram</a>
                <a href="{{ \App\Support\SiteConfig::get('twitter_url', 'https://twitter.com/BDnewsmedia365') }}" target="_blank" rel="noopener" class="hover:text-white">X</a>
            </div>
        </div>
    </div>

    {{-- Main Brand & Search Header --}}
    <header class="bg-white dark:bg-slate-950">
        <div class="mx-auto flex max-w-[1200px] flex-wrap items-center gap-4 px-5 pb-3 pt-4">
            <a href="{{ $locale === 'en' ? route('en.home') : route('bn.home') }}" class="flex items-center gap-3">
                <img src="{{ \App\Support\SiteConfig::logoLight() }}" alt="{{ \App\Support\SiteConfig::name($locale) }}" class="h-13 w-13 rounded-xl border border-[#e3e8e5] bg-white object-contain p-0.5 shadow-sm dark:hidden">
                <img src="{{ \App\Support\SiteConfig::logoDark() }}" alt="{{ \App\Support\SiteConfig::name($locale) }}" class="hidden h-13 w-13 rounded-xl border border-slate-700 bg-slate-900 object-contain p-0.5 shadow-sm dark:block">
                <div>
                    <div class="text-xl font-bold leading-tight tracking-tight text-[#0a6b3d] sm:text-2xl dark:text-emerald-400">
                        {{ \App\Support\SiteConfig::name($locale) }}
                    </div>
                    <div class="text-xs text-[#5b6670] dark:text-slate-400">
                        {{ \App\Support\SiteConfig::tagline($locale) }}
                    </div>
                </div>
            </a>

            <div class="flex-1"></div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form action="{{ $locale === 'en' ? route('en.search') : route('bn.search') }}" method="GET" class="relative w-44 sm:w-64">
                    <label class="sr-only" for="header-search">{{ $locale === 'bn' ? 'খুঁজুন' : 'Search' }}</label>
                    <input id="header-search" type="text" name="q" value="{{ request('q') }}"
                           placeholder="{{ $locale === 'bn' ? 'খুঁজুন...' : 'Search news...' }}"
                           class="min-h-[42px] w-full rounded-full border border-[#d5ddd9] bg-white pl-4 pr-10 text-sm text-[#14181b] placeholder-[#5b6670] focus:border-[#0a6b3d] focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    <button type="submit" aria-label="Search" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#5b6670] hover:text-[#0a6b3d]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z"/></svg>
                    </button>
                </form>

                <button type="button"
                        @click="dark = !dark; localStorage.setItem('bnm_dark', dark ? '1' : '0')"
                        class="inline-flex min-h-[42px] items-center justify-center rounded-full border border-[#d5ddd9] px-3.5 text-sm hover:bg-gray-50 dark:border-slate-700 dark:hover:bg-slate-800"
                        title="Toggle Dark Mode">
                    <span x-show="!dark">🌙</span>
                    <span x-show="dark" x-cloak>☀️</span>
                </button>

                <a href="{{ $switchUrl ?? ($locale === 'bn' ? route('en.home') : route('bn.home')) }}"
                   translate="no"
                   class="notranslate inline-flex min-h-[42px] items-center rounded-full border border-[#d5ddd9] bg-white px-4 text-sm font-semibold text-[#14181b] hover:border-[#0a6b3d] hover:text-[#0a6b3d] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    {{ $locale === 'bn' ? 'Eng' : 'বাংলা' }}
                </a>

                <button type="button" @click="megaMenu = true"
                        class="inline-flex min-h-[42px] items-center rounded-full border border-[#d5ddd9] px-3 text-[#14181b] hover:bg-gray-50 dark:border-slate-700 dark:text-slate-100 dark:hover:bg-slate-800"
                        aria-label="Open menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>

        {{-- Primary Navigation Bar --}}
        <nav aria-label="Primary Navigation" class="border-t border-[#e3e8e5] border-b-2 border-b-[#14181b] bg-white dark:border-slate-800 dark:border-b-slate-600 dark:bg-slate-950">
            <div class="mx-auto flex max-w-[1200px] items-center gap-6 overflow-x-auto whitespace-nowrap px-5 text-[15px] font-semibold scrollbar-none">
                <a href="{{ $locale === 'en' ? route('en.home') : route('bn.home') }}"
                   class="py-3.5 {{ request()->routeIs('*.home') ? 'border-b-[3px] border-[#0a6b3d] text-[#0a6b3d] dark:text-emerald-400' : 'text-[#14181b] hover:text-[#0a6b3d] dark:text-slate-200' }}">
                    {{ $locale === 'bn' ? 'প্রচ্ছদ' : 'Home' }}
                </a>
                <a href="{{ $locale === 'en' ? route('en.latest') : route('bn.latest') }}"
                   class="py-3.5 {{ request()->routeIs('*.latest') ? 'border-b-[3px] border-[#0a6b3d] text-[#0a6b3d] dark:text-emerald-400' : 'text-[#14181b] hover:text-[#0a6b3d] dark:text-slate-200' }}">
                    {{ $locale === 'bn' ? 'সর্বশেষ' : 'Latest' }}
                </a>
                @foreach ($navCategories as $navCat)
                    <a href="{{ $locale === 'en' ? route('en.category', $navCat->slug) : route('bn.category', $navCat->slug) }}"
                       class="py-3.5 {{ (isset($activeCategory) && $activeCategory->id === $navCat->id) ? 'border-b-[3px] border-[#0a6b3d] text-[#0a6b3d] dark:text-emerald-400' : 'text-[#14181b] hover:text-[#0a6b3d] dark:text-slate-200' }}">
                        {{ $navCat->label($locale) }}
                    </a>
                @endforeach
                <a href="{{ $locale === 'en' ? route('en.promote') : route('bn.promote') }}"
                   class="py-3.5 {{ request()->routeIs('*.promote') ? 'border-b-[3px] border-[#0a6b3d] text-[#0a6b3d] dark:text-emerald-400' : 'text-[#c8102e] hover:text-[#0a6b3d] dark:text-rose-400' }}">
                    {{ $locale === 'bn' ? 'প্রমোশন' : 'Promote' }}
                </a>
            </div>
        </nav>
    </header>

    {{-- Full-Screen Mega-Menu Drawer --}}
    <div x-show="megaMenu" x-cloak x-transition.opacity class="fixed inset-0 z-50 overflow-y-auto bg-white/98 backdrop-blur dark:bg-slate-950/98">
        <div class="mx-auto max-w-6xl px-5 py-6">
            <div class="flex items-center justify-between border-b border-gray-200 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/bnm-logo.jpg') }}" alt="BNM" class="h-10 w-10 rounded-lg bg-white object-contain p-0.5">
                    <div>
                        <div class="text-lg font-bold text-[#0a6b3d] dark:text-emerald-400">Bangladesh News Media</div>
                        <div class="text-xs text-[#5b6670]">তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!</div>
                    </div>
                </div>
                <button type="button" @click="megaMenu = false" class="rounded-full border border-gray-300 px-3.5 py-1.5 text-sm font-bold hover:bg-gray-100 dark:border-slate-700 dark:hover:bg-slate-800">
                    ✕ {{ $locale === 'bn' ? 'বন্ধ করুন' : 'Close' }}
                </button>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-8 md:grid-cols-12">
                <div class="md:col-span-8">
                    <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-gray-400">{{ $locale === 'bn' ? 'সকল বিভাগ' : 'All Sections' }}</h3>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <a href="{{ $locale === 'en' ? route('en.home') : route('bn.home') }}" class="flex items-center justify-between rounded border border-gray-100 p-3 font-semibold hover:border-[#0a6b3d] hover:text-[#0a6b3d] dark:border-slate-800">
                            <span>{{ $locale === 'bn' ? 'প্রচ্ছদ' : 'Home' }}</span><span class="text-[#c8102e]">›</span>
                        </a>
                        <a href="{{ $locale === 'en' ? route('en.latest') : route('bn.latest') }}" class="flex items-center justify-between rounded border border-gray-100 p-3 font-semibold hover:border-[#0a6b3d] hover:text-[#0a6b3d] dark:border-slate-800">
                            <span>{{ $locale === 'bn' ? 'সর্বশেষ' : 'Latest' }}</span><span class="text-[#c8102e]">›</span>
                        </a>
                        @foreach ($allCategories as $cat)
                            <a href="{{ $locale === 'en' ? route('en.category', $cat->slug) : route('bn.category', $cat->slug) }}"
                               class="flex items-center justify-between rounded border border-gray-100 p-3 font-semibold hover:border-[#0a6b3d] hover:text-[#0a6b3d] dark:border-slate-800">
                                <span>{{ $cat->label($locale) }}</span><span class="text-[#c8102e]">›</span>
                            </a>
                        @endforeach
                        <a href="{{ $locale === 'en' ? route('en.promote') : route('bn.promote') }}"
                           class="flex items-center justify-between rounded border border-gray-100 p-3 font-semibold text-[#c8102e] hover:border-[#0a6b3d] hover:text-[#0a6b3d] dark:border-slate-800 dark:text-rose-400">
                            <span>{{ $locale === 'bn' ? 'বিজনেস প্রমোশন' : 'Promote' }}</span><span class="text-[#c8102e]">›</span>
                        </a>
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

                    <div class="rounded-lg bg-[#e8f3ec] p-4 dark:bg-emerald-950/40">
                        <div class="text-sm font-bold text-[#0a6b3d] dark:text-emerald-300">BNM Newsroom CMS</div>
                        <p class="mt-1 text-xs text-emerald-800 dark:text-emerald-400">Editorial team &amp; Facebook Photocard Studio access.</p>
                        <a href="/admin" class="mt-3 inline-block rounded bg-[#0a6b3d] px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-800">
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

    {{-- Dark Editorial Footer --}}
    <footer class="mt-10 bg-[#14181b] py-9 text-sm text-[#d5ddd9]">
        <div class="mx-auto max-w-[1200px] px-5">
            <div class="flex flex-wrap justify-between gap-8 border-b border-white/10 pb-7">
                <div class="max-w-sm">
                    <div class="flex items-center gap-3">
                        <img src="{{ \App\Support\SiteConfig::logoDark() }}" alt="{{ \App\Support\SiteConfig::name($locale) }}" class="h-10 w-10 rounded-lg bg-white object-contain p-0.5">
                        <div>
                            <div class="text-lg font-bold text-white">{{ \App\Support\SiteConfig::name($locale) }}</div>
                            <div class="text-xs text-[#9fb0a7]">{{ \App\Support\SiteConfig::tagline($locale) }}</div>
                        </div>
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-[#9fb0a7]">
                        {{ \App\Support\SiteConfig::footerText($locale) }} &middot; {{ \App\Support\SiteConfig::contactEmail() }}
                    </p>
                </div>

                <div class="text-xs leading-7">
                    <div class="mb-1 font-bold uppercase tracking-wider text-white/60">{{ $locale === 'bn' ? 'বিভাগসমূহ' : 'Sections' }}</div>
                    <div class="grid grid-cols-2 gap-x-6 gap-y-1">
                        @foreach ($allCategories->take(8) as $cat)
                            <a href="{{ $locale === 'en' ? route('en.category', $cat->slug) : route('bn.category', $cat->slug) }}" class="hover:text-white">
                                {{ $cat->label($locale) }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="text-xs leading-7">
                    <div class="mb-1 font-bold uppercase tracking-wider text-white/60">{{ $locale === 'bn' ? 'নীতিমালা ও সংযোগ' : 'Policies & Connect' }}</div>
                    <div class="grid grid-cols-2 gap-x-6 gap-y-1">
                        <a href="{{ $locale === 'en' ? route('en.pages.about') : route('bn.pages.about') }}" class="hover:text-white">{{ $locale === 'bn' ? 'আমাদের সম্পর্কে' : 'About Us' }}</a>
                        <a href="{{ $locale === 'en' ? route('en.pages.contact') : route('bn.pages.contact') }}" class="hover:text-white">{{ $locale === 'bn' ? 'যোগাযোগ' : 'Contact Us' }}</a>
                        <a href="{{ $locale === 'en' ? route('en.pages.advertise') : route('bn.pages.advertise') }}" class="hover:text-white">{{ $locale === 'bn' ? 'বিজ্ঞাপন' : 'Advertise' }}</a>
                        <a href="{{ $locale === 'en' ? route('en.promote') : route('bn.promote') }}" class="hover:text-white">{{ $locale === 'bn' ? 'ফ্রি বিজনেস প্রমোশন' : 'Free Business Promo' }}</a>
                        <a href="{{ $locale === 'en' ? route('en.pages.editorial') : route('bn.pages.editorial') }}" class="hover:text-white">{{ $locale === 'bn' ? 'সম্পাদকীয় নীতিমালা' : 'Editorial Policy' }}</a>
                        <a href="{{ $locale === 'en' ? route('en.pages.corrections') : route('bn.pages.corrections') }}" class="hover:text-white">{{ $locale === 'bn' ? 'সংশোধনী নীতি' : 'Corrections Policy' }}</a>
                        <a href="{{ $locale === 'en' ? route('en.pages.privacy') : route('bn.pages.privacy') }}" class="hover:text-white">{{ $locale === 'bn' ? 'গোপনীয়তা নীতি' : 'Privacy Policy' }}</a>
                        <a href="{{ $locale === 'en' ? route('en.pages.terms') : route('bn.pages.terms') }}" class="hover:text-white">{{ $locale === 'bn' ? 'নীতি ও শর্ত' : 'Terms' }}</a>
                        <a href="{{ $locale === 'en' ? route('en.rss') : route('bn.rss') }}" class="hover:text-white">RSS</a>
                    </div>
                </div>
            </div>

            <div class="pt-5 text-xs text-[#9fb0a7]">
                © {{ $locale === 'bn' ? \App\Support\BanglaHelper::digits(date('Y')) : date('Y') }}
                {{ $locale === 'bn' ? 'বাংলাদেশ নিউজ মিডিয়া (bangladeshnewsmedia.net)। সর্বস্বত্ব সংরক্ষিত।' : 'Bangladesh News Media (bangladeshnewsmedia.net). All rights reserved.' }}
            </div>
        </div>
    </footer>

    <div id="google_translate_element" class="hidden" aria-hidden="true"></div>
    <script>
        (function () {
            var targetLang = @js($locale === 'en' ? 'en' : 'bn');
            var cookieValue = '/auto/' + targetLang;
            document.cookie = 'googtrans=' + cookieValue + '; path=/';
            if (location.hostname && location.hostname.indexOf('.') !== -1) {
                document.cookie = 'googtrans=' + cookieValue + '; path=/; domain=.' + location.hostname;
            }
        })();
        function googleTranslateElementInit() {
            if (window.google && google.translate && google.translate.TranslateElement) {
                new google.translate.TranslateElement({
                    pageLanguage: 'auto',
                    includedLanguages: 'en,bn',
                    autoDisplay: false
                }, 'google_translate_element');
            }
        }
    </script>
    <script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" defer></script>

    @livewireScripts
    @stack('scripts')
</body>
</html>
