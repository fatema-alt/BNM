@extends('layouts.portal')

@section('title', ($pageCopy['hero_badge'] ?? ($locale === 'bn' ? 'ফ্রি বিজনেস প্রমোশন' : 'Free Business Promotion')) . ' | ' . \App\Support\SiteConfig::name($locale))
@section('meta_description', $pageCopy['hero_subtitle'] ?? '')

@push('head')
<style>
    .bnm-promo {
        --promo-green: #087447;
        --promo-green-dark: #075b39;
        --promo-green-soft: #eaf6ef;
        --promo-ink: #17231d;
        --promo-muted: #68756e;
        --promo-line: #e4ebe6;
        --promo-page: #f6f9f7;
        --promo-dark: #111a16;
        --promo-shadow: 0 18px 50px rgba(22, 53, 37, .08);
    }
    .dark .bnm-promo {
        --promo-ink: #f1f5f9;
        --promo-muted: #94a3b8;
        --promo-line: #1e293b;
        --promo-page: #020617;
    }
    .bnm-promo-hero {
        background: radial-gradient(circle at 85% 15%, #e6f5eb 0, transparent 31%), linear-gradient(180deg, #fbfdfb, #ffffff);
    }
    .dark .bnm-promo-hero {
        background: #020617;
    }
    .bnm-offer-card {
        position: relative;
        overflow: hidden;
        box-shadow: var(--promo-shadow);
    }
    .bnm-offer-card::before {
        content: "";
        position: absolute;
        width: 170px;
        height: 170px;
        right: -75px;
        top: -80px;
        border-radius: 50%;
        background: #e9f6ed;
        pointer-events: none;
    }
    .dark .bnm-offer-card::before {
        background: rgba(16, 185, 129, 0.08);
    }
    .bnm-work-thumb {
        aspect-ratio: 4 / 5;
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #213d2e, #101713 70%);
    }
    .bnm-work-card:nth-child(2) .bnm-work-thumb {
        background: linear-gradient(135deg, #4a3323, #171a16 72%);
    }
    .bnm-work-card:nth-child(3) .bnm-work-thumb {
        background: linear-gradient(135deg, #283e4b, #121916 72%);
    }
    .bnm-work-thumb::before,
    .bnm-work-thumb::after {
        content: "";
        position: absolute;
        left: 50%;
        top: 50%;
        transform: translate(-50%, -50%);
        border: 1px solid rgba(255, 255, 255, .12);
        border-radius: 50%;
        width: 210px;
        height: 210px;
        pointer-events: none;
    }
    .bnm-work-thumb::after {
        width: 150px;
        height: 150px;
    }
    .bnm-form-step {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .bnm-form-step::after {
        content: "";
        height: 1px;
        background: var(--promo-line);
        flex: 1;
    }
</style>
@endpush

@section('content')
@php
    $isBn = $locale === 'bn';
    $calendarEnabled = (bool) ($availability['enabled'] ?? true);

    $categories = $isBn
        ? [
            'restaurant_food' => 'রেস্তোরাঁ ও ফুড বিজনেস',
            'fashion_clothing' => 'ফ্যাশন, বুটিক ও ক্লথিং',
            'ecommerce_fcommerce' => 'ই-কমার্স / এফ-কমার্স',
            'electronics_gadget' => 'ইলেকট্রনিক্স ও গ্যাজেট',
            'real_estate' => 'রিয়েল এস্টেট ও কনস্ট্রাকশন',
            'healthcare_clinic' => 'হেলথকেয়ার, ক্লিনিক ও ফার্মেসি',
            'education_training' => 'শিক্ষা ও ট্রেনিং ইনস্টিটিউট',
            'beauty_salon' => 'বিউটি পার্লার, সেলুন ও স্কিনকেয়ার',
            'manufacturing_wholesale' => 'ম্যানুফ্যাকচারিং ও হোলসেল',
            'local_service' => 'লোকাল সার্ভিস ও অন্যান্য',
        ]
        : [
            'restaurant_food' => 'Food & Restaurant',
            'fashion_clothing' => 'Fashion & Clothing',
            'beauty_salon' => 'Beauty & Lifestyle',
            'ecommerce_fcommerce' => 'E-commerce / F-commerce',
            'electronics_gadget' => 'Electronics & Technology',
            'education_training' => 'Education & Training',
            'healthcare_clinic' => 'Healthcare',
            'real_estate' => 'Real Estate & Construction',
            'manufacturing_wholesale' => 'Manufacturing',
            'local_service' => 'Other',
        ];

    $districts = $isBn
        ? [
            'Dhaka' => 'ঢাকা',
            'Narayanganj' => 'নারায়ণগঞ্জ',
            'Gazipur' => 'গাজীপুর',
            'Chattogram' => 'চট্টগ্রাম',
            'Sylhet' => 'সিলেট',
            'Rajshahi' => 'রাজশাহী',
            'Khulna' => 'খুলনা',
            'Cumilla' => 'কুমিল্লা',
            'Rangpur' => 'রংপুর',
            'Mymensingh' => 'ময়মনসিংহ',
            'Barishal' => 'বরিশাল',
            'Nationwide / Online' => 'সারাদেশ / অনলাইন ভিত্তিক',
            'Other' => 'অন্যান্য জেলা',
        ]
        : [
            'Dhaka' => 'Dhaka',
            'Narayanganj' => 'Narayanganj',
            'Gazipur' => 'Gazipur',
            'Chattogram' => 'Chattogram',
            'Sylhet' => 'Sylhet',
            'Rajshahi' => 'Rajshahi',
            'Khulna' => 'Khulna',
            'Cumilla' => 'Cumilla',
            'Barishal' => 'Barishal',
            'Rangpur' => 'Rangpur',
            'Mymensingh' => 'Mymensingh',
            'Nationwide / Online' => 'Nationwide / Online',
            'Other' => 'Other',
        ];

    $revenues = $isBn
        ? [
            'under_1l' => 'নতুন শুরু / মাসিক ১ লক্ষ টাকার নিচে',
            '1l_5l' => 'মাসিক ১ – ৫ লক্ষ টাকা',
            '5l_20l' => 'মাসিক ৫ – ২০ লক্ষ টাকা',
            '20l_plus' => 'মাসিক ২০ লক্ষ টাকার বেশি',
        ]
        : [
            'under_1l' => 'New business / Under ৳1L',
            '1l_5l' => 'Growing business (৳1L – ৳5L)',
            '5l_20l' => 'Established business (৳5L – ৳20L)',
            '20l_plus' => 'Scale business (৳20L+)',
        ];

    $goals = $isBn
        ? [
            'brand_awareness' => 'ব্র্যান্ড পরিচিতি বাড়ানো',
            'sales_leads' => 'বিক্রি ও কাস্টমার ইনকোয়ারি বাড়ানো',
            'new_launch' => 'নতুন পণ্য বা শাখা উদ্বোধন',
            'store_footfall' => 'শপ বা শোরুমে কাস্টমার ভিজিট বাড়ানো',
        ]
        : [
            'brand_awareness' => 'Introduce my business / Brand awareness',
            'sales_leads' => 'Increase sales & customer inquiries',
            'new_launch' => 'Promote a new product or branch',
            'store_footfall' => 'Drive store / showroom footfall',
        ];
@endphp

<div class="bnm-promo text-[#17231d] dark:text-slate-100" x-data="{ modalOpen: false, modalTitle: '', modalEmbedUrl: '', modalExternalUrl: '' }">
    {{-- Hero Section --}}
    @if ($pageConfig['show_hero'] ?? true)
        <section class="bnm-promo-hero py-14 lg:py-[72px]" id="home">
            <div class="mx-auto grid max-w-[1120px] grid-cols-1 items-center gap-10 px-5 lg:grid-cols-[1.12fr_0.88fr] lg:gap-14">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-[#d5eadc] bg-[#eaf6ef] px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-[#087447] dark:border-emerald-800/60 dark:bg-emerald-950/60 dark:text-emerald-400">
                        <span class="h-[7px] w-[7px] rounded-full bg-[#1c9b5e]"></span>
                        {{ $pageCopy['hero_badge'] }}
                    </span>

                    <h1 class="font-editorial mt-5 max-w-[660px] text-[36px] font-bold leading-[1.06] tracking-[-0.03em] text-[#17231d] sm:text-[48px] lg:text-[56px] dark:text-white">
                        {{ $pageCopy['hero_title'] }}
                    </h1>

                    <p class="mt-4 max-w-[590px] text-[15px] leading-relaxed text-[#68756e] sm:text-base dark:text-slate-300">
                        {{ $pageCopy['hero_subtitle'] }}
                    </p>

                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="#register"
                           class="inline-flex min-h-[46px] items-center justify-center gap-2 rounded-[11px] bg-[#087447] px-5 py-3 text-[13px] font-bold text-white shadow-[0_8px_20px_rgba(8,116,71,0.17)] transition hover:-translate-y-0.5 hover:bg-[#075b39] max-sm:w-full">
                            {{ $pageCopy['hero_primary_cta'] }} <span aria-hidden="true">→</span>
                        </a>
                        @if ($pageConfig['show_showcase'] ?? true)
                            <a href="#work"
                               class="inline-flex min-h-[46px] items-center justify-center gap-2 rounded-[11px] border border-[#e4ebe6] bg-white px-5 py-3 text-[13px] font-bold text-[#17231d] transition hover:border-[#b7d7c3] hover:bg-[#fbfefc] max-sm:w-full dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                {{ $pageCopy['hero_secondary_cta'] }} <span aria-hidden="true">▶</span>
                            </a>
                        @endif
                    </div>

                    <div class="mt-9 flex flex-wrap gap-7 border-t border-[#e4ebe6] pt-5 dark:border-slate-800">
                        <div>
                            <strong class="block text-[21px] font-extrabold tracking-tight tabular-nums">{{ $pageCopy['stat_1_value'] }}</strong>
                            <span class="text-[11px] text-[#68756e] dark:text-slate-400">{{ $pageCopy['stat_1_label'] }}</span>
                        </div>
                        <div>
                            <strong class="block text-[21px] font-extrabold tracking-tight tabular-nums">{{ $pageCopy['stat_2_value'] }}</strong>
                            <span class="text-[11px] text-[#68756e] dark:text-slate-400">{{ $pageCopy['stat_2_label'] }}</span>
                        </div>
                        <div>
                            <strong class="block text-[21px] font-extrabold tracking-tight tabular-nums">{{ $pageCopy['stat_3_value'] }}</strong>
                            <span class="text-[11px] text-[#68756e] dark:text-slate-400">{{ $pageCopy['stat_3_label'] }}</span>
                        </div>
                    </div>
                </div>

                @if ($pageConfig['show_package'] ?? true)
                    <aside class="bnm-offer-card rounded-[22px] border border-[#e0ebe3] bg-white p-6 dark:border-slate-800 dark:bg-slate-900" id="benefits">
                        <div class="relative mb-5 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-extrabold uppercase tracking-wide text-[#087447] dark:text-emerald-400">
                                    {{ $pageCopy['package_eyebrow'] }}
                                </div>
                                <h2 class="font-editorial mt-1 text-[23px] font-bold leading-tight text-[#17231d] dark:text-white">
                                    {{ $pageCopy['package_title'] }}
                                </h2>
                            </div>
                            <span class="whitespace-nowrap rounded-lg bg-[#edf7f0] px-2.5 py-1.5 text-[10px] font-extrabold text-[#087447] dark:bg-emerald-950 dark:text-emerald-300">
                                {{ $pageCopy['package_badge'] }}
                            </span>
                        </div>

                        <ul class="relative grid gap-4">
                            @foreach (($pageCopy['package_items'] ?? []) as $item)
                                <li class="grid grid-cols-[20px_1fr] items-start gap-2.5 text-[13px] font-bold">
                                    <span class="mt-0.5 grid h-[19px] w-[19px] place-items-center rounded-full bg-[#eaf6ef] text-[11px] text-[#087447] dark:bg-emerald-950 dark:text-emerald-400">✓</span>
                                    <span>
                                        <span class="text-[#17231d] dark:text-white">{{ $item['title'] ?? '' }}</span>
                                        <small class="mt-0.5 block text-[11px] font-normal text-[#68756e] dark:text-slate-400">{{ $item['desc'] ?? '' }}</small>
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="relative mt-5 rounded-[13px] border border-[#e4ebe6] bg-[#f8fbf9] p-3.5 dark:border-slate-800 dark:bg-slate-950">
                            <div class="mb-2 text-[10px] font-semibold uppercase tracking-wide text-[#68756e] dark:text-slate-400">
                                {{ $isBn ? 'আমাদের মূল চ্যানেলসমূহ' : 'OUR MAIN CHANNELS' }}
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a href="https://www.facebook.com/bangladeshnewsmediaofficial" target="_blank" rel="noopener"
                                   class="rounded-[7px] border border-[#e4ebe6] bg-white px-2.5 py-1.5 text-[10px] font-bold text-[#17231d] hover:border-[#087447] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Facebook</a>
                                <a href="https://www.youtube.com/@bangladeshnewsmedia" target="_blank" rel="noopener"
                                   class="rounded-[7px] border border-[#e4ebe6] bg-white px-2.5 py-1.5 text-[10px] font-bold text-[#17231d] hover:border-[#087447] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">YouTube</a>
                                <a href="https://www.tiktok.com/@bangladeshnewsmed" target="_blank" rel="noopener"
                                   class="rounded-[7px] border border-[#e4ebe6] bg-white px-2.5 py-1.5 text-[10px] font-bold text-[#17231d] hover:border-[#087447] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">TikTok*</a>
                            </div>
                        </div>
                    </aside>
                @endif
            </div>
        </section>
    @endif

    {{-- Showcase Section (Dark #111a16) --}}
    @if ($pageConfig['show_showcase'] ?? true)
        <section class="bg-[#111a16] py-14 text-white lg:py-[76px]" id="work">
            <div class="mx-auto max-w-[1120px] px-5">
                <div class="mb-7 flex flex-col items-start justify-between gap-4 md:flex-row md:items-end">
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-[1px] text-[#80d5a4]">
                            {{ $pageCopy['showcase_eyebrow'] }}
                        </div>
                        <h2 class="font-editorial mt-1.5 text-[28px] font-bold leading-[1.1] tracking-tight sm:text-[38px]">
                            {{ $pageCopy['showcase_title'] }}
                        </h2>
                        <p class="mt-2.5 max-w-[540px] text-[13px] text-[#aab8b0]">
                            {{ $pageCopy['showcase_subtitle'] }}
                        </p>
                    </div>
                    <a href="https://www.facebook.com/bangladeshnewsmediaofficial/reels/" target="_blank" rel="noopener"
                       class="whitespace-nowrap text-[12px] font-bold text-[#8ce0ad] hover:underline">
                        {{ $isBn ? 'ফেসবুকে আরও দেখুন →' : 'More on Facebook →' }}
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-[18px] sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($showcaseReels as $index => $reel)
                        @php
                            $reelTitle = $isBn ? $reel['title_bn'] : $reel['title_en'];
                            $reelTag = $isBn ? $reel['tag_bn'] : $reel['tag_en'];
                        @endphp
                        <article class="bnm-work-card overflow-hidden rounded-[16px] border border-[#2b3831] bg-[#18221c]">
                            <div class="bnm-work-thumb grid place-items-center">
                                @if (!empty($reel['thumbnail_url']))
                                    <img src="{{ $reel['thumbnail_url'] }}" alt="{{ $reelTitle }}"
                                         class="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#111a16]/70 via-transparent to-[#111a16]/40"></div>
                                    <span class="absolute left-[13px] top-[13px] z-10 rounded-[6px] border border-white/20 bg-[#111a16]/75 px-2 py-1 text-[9px] font-bold uppercase tracking-wide text-[#e6f5eb] backdrop-blur-sm">
                                        {{ $reelTag }}
                                    </span>
                                    <span class="absolute right-[13px] top-[14px] z-10 rounded bg-[#111a16]/70 px-1.5 py-0.5 text-[10px] tabular-nums text-[#d3e2d9]">
                                        0{{ $index + 1 }}
                                    </span>
                                    <button type="button"
                                            @click="modalTitle = @js($reelTitle); modalEmbedUrl = @js($reel['embed_url'] ?? ''); modalExternalUrl = @js($reel['url']); modalOpen = true; if (typeof fbq === 'function') { fbq('track', 'ViewContent', { content_name: @js($reelTitle), content_category: 'Business Promo Reel' }); }"
                                            class="relative z-10 grid h-[54px] w-[54px] cursor-pointer place-items-center rounded-full bg-white/95 pl-1 text-[19px] text-[#087447] shadow-[0_8px_25px_rgba(0,0,0,0.35)] transition-transform hover:scale-105"
                                            aria-label="Play {{ $reelTitle }}">
                                        ▶
                                    </button>
                                @elseif (!empty($reel['embed_url']))
                                    <iframe src="{{ $reel['embed_url'] }}"
                                            class="pointer-events-none absolute inset-0 h-full w-full border-0"
                                            loading="lazy"
                                            tabindex="-1"
                                            aria-hidden="true"></iframe>
                                    <button type="button"
                                            @click="modalTitle = @js($reelTitle); modalEmbedUrl = @js($reel['embed_url'] ?? ''); modalExternalUrl = @js($reel['url']); modalOpen = true; if (typeof fbq === 'function') { fbq('track', 'ViewContent', { content_name: @js($reelTitle), content_category: 'Business Promo Reel' }); }"
                                            class="absolute inset-0 z-10 cursor-pointer bg-transparent"
                                            aria-label="Play {{ $reelTitle }}"></button>
                                @endif
                            </div>

                            <div class="p-[15px]">
                                <div class="flex items-center justify-between gap-2">
                                    <small class="text-[10px] text-[#a9b7af]">Bangladesh News Media</small>
                                    <span class="rounded bg-white/10 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#8ce0ad]">{{ $reelTag }}</span>
                                </div>
                                <h3 class="mt-1.5 mb-3 text-[14px] font-bold text-white">{{ $reelTitle }}</h3>
                                <div class="flex items-center justify-between border-t border-[#2b3831] pt-2.5 text-[10px] text-[#a9b7af]">
                                    <span class="capitalize">{{ $reel['platform'] }} Reel</span>
                                    <a href="{{ $reel['url'] }}" target="_blank" rel="noopener" class="font-bold text-[#8ce0ad] hover:underline">
                                        {{ $isBn ? 'ফেসবুকে দেখুন ↗' : 'Watch Reel ↗' }}
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 3-Step Process Section --}}
    @if ($pageConfig['show_steps'] ?? true)
        <section class="bg-white py-14 lg:py-[76px] dark:bg-slate-950" id="steps">
            <div class="mx-auto max-w-[1120px] px-5">
                <div class="text-[10px] font-extrabold uppercase tracking-[1px] text-[#087447] dark:text-emerald-400">
                    {{ $pageCopy['steps_eyebrow'] }}
                </div>
                <h2 class="font-editorial mt-1.5 text-[28px] font-bold leading-[1.1] tracking-tight text-[#17231d] sm:text-[38px] dark:text-white">
                    {{ $pageCopy['steps_title'] }}
                </h2>

                <div class="mt-7 grid grid-cols-1 gap-[17px] md:grid-cols-3">
                    @foreach (($pageCopy['steps'] ?? []) as $i => $step)
                        <article class="rounded-[15px] border border-[#e4ebe6] bg-[#fbfdfb] p-[22px] dark:border-slate-800 dark:bg-slate-900">
                            <span class="grid h-[31px] w-[31px] place-items-center rounded-[9px] bg-[#eaf6ef] text-[11px] font-extrabold tabular-nums text-[#087447] dark:bg-emerald-950 dark:text-emerald-400">
                                0{{ $i + 1 }}
                            </span>
                            <h3 class="mt-4 mb-1.5 text-[15px] font-bold text-[#17231d] dark:text-white">{{ $step['title'] ?? '' }}</h3>
                            <p class="m-0 text-[12px] leading-relaxed text-[#68756e] dark:text-slate-400">{{ $step['desc'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Registration & Booking Section --}}
    <section class="bg-[#f6f9f7] py-14 lg:py-[76px] dark:bg-slate-900/40" id="register">
        <div class="mx-auto grid max-w-[1120px] grid-cols-1 items-start gap-8 px-5 lg:grid-cols-[0.78fr_1.22fr] lg:gap-[42px]">
            <div class="lg:sticky lg:top-8">
                <div class="text-[10px] font-extrabold uppercase tracking-[1px] text-[#087447] dark:text-emerald-400">
                    {{ $pageCopy['form_eyebrow'] }}
                </div>
                <h2 class="font-editorial mt-1.5 text-[28px] font-bold leading-[1.1] tracking-tight text-[#17231d] sm:text-[38px] dark:text-white">
                    {{ $pageCopy['form_title'] }}
                </h2>
                <p class="mt-2.5 text-[13px] leading-relaxed text-[#68756e] dark:text-slate-400">
                    {{ $pageCopy['form_subtitle'] }}
                </p>

                @if ($pageConfig['show_faq'] ?? true)
                    <div class="mt-4 space-y-3">
                        @foreach (($pageCopy['faqs'] ?? []) as $faq)
                            <div class="rounded-[13px] border border-[#e4ebe6] bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                                <strong class="mb-1 block text-[12px] font-bold text-[#17231d] dark:text-white">{{ $faq['q'] ?? '' }}</strong>
                                <p class="m-0 text-[11px] leading-relaxed text-[#68756e] dark:text-slate-400">{{ $faq['a'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                @if (session('promo_registered'))
                    <div class="rounded-[19px] border border-[#087447]/30 bg-white p-7 shadow-[0_12px_36px_rgba(22,53,37,0.045)] dark:border-emerald-800 dark:bg-slate-900">
                        <div class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-[#eaf6ef] text-lg font-bold text-[#087447] dark:bg-emerald-950 dark:text-emerald-400">✓</div>
                        <h3 class="font-editorial mt-3 text-2xl font-bold text-[#17231d] dark:text-white">
                            {{ $isBn ? 'আপনার রেজিস্ট্রেশন ও বুকিং সম্পন্ন হয়েছে' : 'Your registration and booking are confirmed' }}
                        </h3>
                        <p class="mt-2 text-xs leading-relaxed text-[#68756e] dark:text-slate-300">
                            @if (session('promo_business_name'))
                                {{ $isBn
                                    ? session('promo_business_name') . '-এর তথ্য ও বুকিং আমাদের টিমের কাছে পৌঁছেছে। নির্ধারিত সময়ে আমাদের প্রতিনিধি আপনার সাথে যোগাযোগ করবেন।'
                                    : 'We have received the details and booking for ' . session('promo_business_name') . '. Our team will reach out at your scheduled slot.' }}
                            @endif
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @if (session('promo_lead_id'))
                                <span class="rounded-lg bg-[#f6f9f7] px-3 py-1.5 font-mono text-[11px] text-[#17231d] dark:bg-slate-800 dark:text-slate-200">
                                    Reference: #BNM-{{ session('promo_lead_id') }}
                                </span>
                            @endif
                            @if (session('promo_booked_slot'))
                                <span class="rounded-lg bg-[#eaf6ef] px-3 py-1.5 text-[11px] font-bold text-[#087447] dark:bg-emerald-950 dark:text-emerald-300">
                                    {{ $isBn ? 'বুক করা সময়: ' : 'Booked Slot: ' }}{{ session('promo_booked_slot') }}
                                </span>
                            @endif
                        </div>
                        <div class="mt-6 flex flex-wrap gap-3 border-t border-[#e4ebe6] pt-4 dark:border-slate-800">
                            <a href="https://www.facebook.com/bangladeshnewsmediaofficial" target="_blank" rel="noopener"
                               class="rounded-[10px] bg-[#087447] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#075b39]">
                                {{ $isBn ? 'ফেসবুক পেজ ফলো করুন' : 'Follow our Facebook Page' }}
                            </a>
                            <a href="{{ $isBn ? route('bn.promote') : route('en.promote') }}"
                               class="rounded-[10px] border border-[#e4ebe6] px-4 py-2.5 text-xs font-bold text-[#17231d] hover:border-[#087447] dark:border-slate-700 dark:text-slate-200">
                                {{ $isBn ? 'আরেকটি স্লট বুক করুন' : 'Book another slot' }}
                            </a>
                        </div>
                    </div>
                @else
                    <form action="{{ route('promote.register') }}" method="POST" id="promo-registration-form"
                          class="rounded-[19px] border border-[#e4ebe6] bg-white p-5 shadow-[0_12px_36px_rgba(22,53,37,0.045)] sm:p-[26px] dark:border-slate-800 dark:bg-slate-900">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $locale }}">

                        {{-- Attribution & Retargeting Hidden Fields --}}
                        <input type="hidden" name="utm_source" id="field_utm_source" value="{{ old('utm_source', request('utm_source')) }}">
                        <input type="hidden" name="utm_medium" id="field_utm_medium" value="{{ old('utm_medium', request('utm_medium')) }}">
                        <input type="hidden" name="utm_campaign" id="field_utm_campaign" value="{{ old('utm_campaign', request('utm_campaign')) }}">
                        <input type="hidden" name="utm_content" id="field_utm_content" value="{{ old('utm_content', request('utm_content')) }}">
                        <input type="hidden" name="utm_term" id="field_utm_term" value="{{ old('utm_term', request('utm_term')) }}">
                        <input type="hidden" name="fbclid" id="field_fbclid" value="{{ old('fbclid', request('fbclid')) }}">
                        <input type="hidden" name="gclid" id="field_gclid" value="{{ old('gclid', request('gclid')) }}">
                        <input type="hidden" name="referrer_url" id="field_referrer_url" value="{{ old('referrer_url') }}">
                        <input type="hidden" name="landing_url" id="field_landing_url" value="{{ old('landing_url', url()->full()) }}">

                        {{-- Honeypot --}}
                        <div class="hidden" aria-hidden="true">
                            <label for="company_fax">Fax</label>
                            <input type="text" name="company_fax" id="company_fax" tabindex="-1" autocomplete="off">
                        </div>

                        <h3 class="m-0 text-[17px] font-extrabold text-[#17231d] dark:text-white">
                            {{ $isBn ? 'বিজনেস রেজিস্ট্রেশন ফর্ম' : 'Business registration form' }}
                        </h3>
                        <p class="mt-1 mb-5 text-[11px] text-[#68756e] dark:text-slate-400">
                            {{ $isBn ? '* চিহ্নিত ঘরগুলো পূরণ করা বাধ্যতামূলক।' : 'Fields marked with * are required.' }}
                        </p>

                        @if ($errors->any())
                            <div class="mb-5 rounded-[11px] border border-[#c8102e]/30 bg-red-50 p-3.5 text-xs text-[#c8102e] dark:bg-red-950/30 dark:text-red-300">
                                <div class="font-bold">{{ $isBn ? 'অনুগ্রহ করে নিচের তথ্যগুলো যাচাই করুন:' : 'Please check the highlighted fields:' }}</div>
                                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="bnm-form-step mb-3.5 text-[11px] font-extrabold uppercase tracking-[0.7px] text-[#087447] dark:text-emerald-400">
                            {{ $isBn ? 'ধাপ ১ · আপনার প্রতিষ্ঠানের তথ্য' : 'Step 1 · Your information' }}
                        </div>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div class="grid gap-1.5">
                                <label for="owner_name" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'আপনার নাম (মালিক / প্রতিনিধি)' : 'Owner / Representative Name' }} <span class="text-[#d24b4b]">*</span>
                                </label>
                                <input type="text" id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required
                                       placeholder="{{ $isBn ? 'যেমন: তানভীর আহমেদ' : 'e.g. Tanvir Ahmed' }}"
                                       class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] placeholder-[#a0aaa4] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </div>

                            <div class="grid gap-1.5">
                                <label for="business_name" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'প্রতিষ্ঠান বা ব্র্যান্ডের নাম' : 'Business / Brand Name' }} <span class="text-[#d24b4b]">*</span>
                                </label>
                                <input type="text" id="business_name" name="business_name" value="{{ old('business_name') }}" required
                                       placeholder="{{ $isBn ? 'যেমন: গ্রিন লিফ ক্যাফে' : 'e.g. Green Leaf Cafe' }}"
                                       class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] placeholder-[#a0aaa4] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </div>

                            <div class="grid gap-1.5">
                                <label for="phone" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'মোবাইল নম্বর' : 'Mobile Number' }} <span class="text-[#d24b4b]">*</span>
                                </label>
                                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required
                                       placeholder="01XXXXXXXXX"
                                       class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] tabular-nums text-[#17231d] placeholder-[#a0aaa4] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </div>

                            <div class="grid gap-1.5">
                                <label for="whatsapp_number" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'হোয়াটসঅ্যাপ নম্বর' : 'WhatsApp Number' }}
                                </label>
                                <input type="tel" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number') }}"
                                       placeholder="01XXXXXXXXX"
                                       class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] tabular-nums text-[#17231d] placeholder-[#a0aaa4] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </div>

                            <div class="grid gap-1.5 sm:col-span-2">
                                <label for="email" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'ইমেইল ঠিকানা' : 'Email Address' }}
                                </label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}"
                                       placeholder="you@yourbusiness.com"
                                       class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] placeholder-[#a0aaa4] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </div>

                            <div class="grid gap-1.5">
                                <label for="business_category" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'ব্যবসার ক্যাটাগরি' : 'Business Category' }} <span class="text-[#d24b4b]">*</span>
                                </label>
                                <select id="business_category" name="business_category" required
                                        class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">{{ $isBn ? 'ক্যাটাগরি নির্বাচন করুন' : 'Select category' }}</option>
                                    @foreach ($categories as $key => $label)
                                        <option value="{{ $key }}" @selected(old('business_category') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid gap-1.5">
                                <label for="district_city" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'জেলা / শহর' : 'District / City' }} <span class="text-[#d24b4b]">*</span>
                                </label>
                                <select id="district_city" name="district_city" required
                                        class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">{{ $isBn ? 'জেলা নির্বাচন করুন' : 'Select district' }}</option>
                                    @foreach ($districts as $key => $label)
                                        <option value="{{ $key }}" @selected(old('district_city') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid gap-1.5">
                                <label for="monthly_revenue_range" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'ব্যবসার বর্তমান পর্যায়' : 'Business Stage' }}
                                </label>
                                <select id="monthly_revenue_range" name="monthly_revenue_range"
                                        class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">{{ $isBn ? 'নির্বাচন করুন (ঐচ্ছিক)' : 'Select (optional)' }}</option>
                                    @foreach ($revenues as $key => $label)
                                        <option value="{{ $key }}" @selected(old('monthly_revenue_range') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid gap-1.5">
                                <label for="promotion_goal" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'প্রমোশনের মূল লক্ষ্য' : 'Main Promotion Goal' }}
                                </label>
                                <select id="promotion_goal" name="promotion_goal"
                                        class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">{{ $isBn ? 'নির্বাচন করুন (ঐচ্ছিক)' : 'Select (optional)' }}</option>
                                    @foreach ($goals as $key => $label)
                                        <option value="{{ $key }}" @selected(old('promotion_goal') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid gap-1.5">
                                <label for="facebook_page_url" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'ফেসবুক পেজ লিংক' : 'Facebook Page Link' }}
                                </label>
                                <input type="url" id="facebook_page_url" name="facebook_page_url" value="{{ old('facebook_page_url') }}"
                                       placeholder="https://facebook.com/yourbusiness"
                                       class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] placeholder-[#a0aaa4] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </div>

                            <div class="grid gap-1.5">
                                <label for="website_url" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'ওয়েবসাইট লিংক' : 'Website Link' }}
                                </label>
                                <input type="url" id="website_url" name="website_url" value="{{ old('website_url') }}"
                                       placeholder="https://yourbusiness.com"
                                       class="w-full rounded-[9px] border border-[#dfe8e2] bg-white px-3 py-2.5 text-[12px] text-[#17231d] placeholder-[#a0aaa4] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </div>

                            <div class="grid gap-1.5 sm:col-span-2">
                                <label for="business_story" class="text-[11px] font-bold text-[#34423a] dark:text-slate-200">
                                    {{ $isBn ? 'আপনার ব্যবসা সম্পর্কে লিখুন' : 'Tell us about your business' }}
                                </label>
                                <textarea id="business_story" name="business_story" rows="3"
                                          placeholder="{{ $isBn ? 'আপনার মূল পণ্য বা সেবা কী, এবং কেন গ্রাহকরা আপনাকে পছন্দ করেন?' : 'What do you offer, and what makes your business special?' }}"
                                          class="min-h-[86px] w-full resize-y rounded-[9px] border border-[#dfe8e2] bg-white p-3 text-[12px] text-[#17231d] placeholder-[#a0aaa4] focus:border-[#63ae80] focus:outline-none focus:ring-2 focus:ring-[#087447]/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ old('business_story') }}</textarea>
                            </div>
                        </div>

                        @if ($calendarEnabled)
                            <div class="bnm-form-step mt-6 mb-3.5 text-[11px] font-extrabold uppercase tracking-[0.7px] text-[#087447] dark:text-emerald-400">
                                {{ $isBn ? 'ধাপ ২ · পছন্দের তারিখ ও সময়' : 'Step 2 · Preferred booking' }}
                            </div>

                            <div class="rounded-[13px] border border-[#e4ebe6] bg-[#fbfdfb] p-4 dark:border-slate-700 dark:bg-slate-950"
                                 x-data="promoBookingCalendar({
                                     slotsByDate: @js($availability['slots_by_date']),
                                     initialDate: @js(old('booked_date')),
                                     initialTime: @js(old('booked_time')),
                                     locale: @js($locale),
                                     availabilityUrl: @js(route('promote.availability'))
                                 })">
                                <input type="hidden" name="booked_date" x-model="selectedDate" required>
                                <input type="hidden" name="booked_time" x-model="selectedTime" required>

                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <strong class="text-[12px] font-bold text-[#17231d] dark:text-white">
                                        {{ $pageCopy['calendar_heading'] }} <span class="text-[#d24b4b]">*</span>
                                    </strong>
                                    <span x-show="selectedDate && selectedTime" x-cloak
                                          class="rounded-[7px] bg-[#eaf6ef] px-2 py-1 text-[10px] font-extrabold text-[#087447] dark:bg-emerald-950 dark:text-emerald-300"
                                          x-text="selectedSummary()"></span>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <div class="mb-2 flex items-center justify-between text-[11px] font-extrabold">
                                            <button type="button" @click="prevMonth()"
                                                    class="h-[25px] w-[25px] rounded-[7px] border border-[#e4ebe6] bg-white text-center text-[#17231d] hover:border-[#087447] dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                    aria-label="Previous month">‹</button>
                                            <span x-text="monthLabel()"></span>
                                            <button type="button" @click="nextMonth()"
                                                    class="h-[25px] w-[25px] rounded-[7px] border border-[#e4ebe6] bg-white text-center text-[#17231d] hover:border-[#087447] dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                    aria-label="Next month">›</button>
                                        </div>

                                        <div class="grid grid-cols-7 gap-1 text-center">
                                            <template x-for="dayName in weekDays" :key="dayName">
                                                <div class="grid min-h-[26px] place-items-center text-[9px] font-bold text-[#89958e]" x-text="dayName"></div>
                                            </template>
                                            <template x-for="(cell, idx) in calendarCells()" :key="idx">
                                                <div>
                                                    <template x-if="!cell">
                                                        <div class="min-h-[29px]"></div>
                                                    </template>
                                                    <template x-if="cell">
                                                        <button type="button"
                                                                :disabled="!cell.available"
                                                                @click="selectDate(cell.date)"
                                                                :class="{
                                                                    'bg-[#087447] text-white font-extrabold border-[#087447]': selectedDate === cell.date,
                                                                    'bg-white text-[#39463f] border-transparent hover:border-[#9ac9aa] dark:bg-slate-900 dark:text-slate-200': cell.available && selectedDate !== cell.date,
                                                                    'bg-transparent text-[#c6cec9] border-transparent cursor-not-allowed dark:text-slate-600': !cell.available
                                                                }"
                                                                class="grid min-h-[29px] w-full place-items-center rounded-[7px] border text-[10px] tabular-nums transition"
                                                                x-text="cell.day"></button>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                        <div class="mt-2 text-[10px] text-[#68756e] dark:text-slate-400">
                                            {{ $pageCopy['calendar_subheading'] }}
                                        </div>
                                    </div>

                                    <div>
                                        <p class="mt-0 mb-2 text-[10px] font-extrabold text-[#17231d] dark:text-white">
                                            {{ $isBn ? 'খালি থাকা সময়সমূহ' : 'Available time slots' }}
                                        </p>

                                        <template x-if="!selectedDate || availableTimes().length === 0">
                                            <div class="rounded-[8px] border border-dashed border-[#e4ebe6] p-3 text-[11px] text-[#68756e] dark:border-slate-700 dark:text-slate-400">
                                                {{ $isBn ? 'বাম দিক থেকে একটি তারিখ নির্বাচন করুন।' : 'Select an available date on the calendar.' }}
                                            </div>
                                        </template>

                                        <div class="grid gap-[7px]" x-show="selectedDate && availableTimes().length > 0">
                                            <template x-for="slot in availableTimes()" :key="slot">
                                                <button type="button"
                                                        @click="selectedTime = slot"
                                                        :class="selectedTime === slot
                                                            ? 'border-[#087447] text-[#087447] bg-[#eaf6ef] font-extrabold dark:bg-emerald-950 dark:text-emerald-300'
                                                            : 'border-[#e4ebe6] bg-white text-[#17231d] hover:border-[#9ac9aa] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200'"
                                                        class="flex items-center justify-between rounded-[8px] border px-2.5 py-2 text-left text-[11px] tabular-nums transition">
                                                    <span x-text="formatSlot(slot)"></span>
                                                    <span x-show="selectedTime === slot">✓</span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <label class="my-4 flex items-start gap-2.5 text-[10px] leading-relaxed text-[#68756e] dark:text-slate-400">
                            <input type="checkbox" name="consent_marketing" value="1" @checked(old('consent_marketing', true)) required
                                   class="mt-0.5 h-3.5 w-3.5 accent-[#087447]">
                            <span>
                                {{ $isBn
                                    ? 'আমি সম্মতি দিচ্ছি যে বাংলাদেশ নিউজ মিডিয়া আমার প্রদত্ত ফোন, হোয়াটসঅ্যাপ ও ইমেইলে প্রমোশনাল কনটেন্ট ও মার্কেটিং আপডেটের জন্য যোগাযোগ করতে পারবে।'
                                    : 'I agree that Bangladesh News Media may contact me by phone, WhatsApp or email about this promotional request.' }}
                            </span>
                        </label>

                        <button type="submit"
                                class="w-full cursor-pointer rounded-[10px] border-0 bg-[#087447] py-3.5 text-[12px] font-extrabold text-white transition hover:bg-[#075b39]">
                            {{ $pageCopy['submit_button'] }} →
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    {{-- Video Preview Modal (fits cleanly within viewport) --}}
    <div x-show="modalOpen" x-cloak
         @keydown.escape.window="modalOpen = false; modalEmbedUrl = ''"
         @click.self="modalOpen = false; modalEmbedUrl = ''"
         class="fixed inset-0 z-50 grid place-items-center bg-[#050f0a]/80 p-4"
         role="dialog" aria-modal="true">
        <div class="flex max-h-[92vh] w-full max-w-[360px] flex-col rounded-[17px] bg-white p-4 text-center text-[#17231d] shadow-2xl dark:bg-slate-900 dark:text-white">
            <div class="flex shrink-0 items-center justify-between gap-2 pb-2.5">
                <h3 class="truncate text-sm font-bold" x-text="modalTitle"></h3>
                <button type="button" @click="modalOpen = false; modalEmbedUrl = ''"
                        class="grid h-[28px] w-[28px] shrink-0 place-items-center rounded-lg bg-[#f0f4f1] text-xs font-bold text-[#17231d] dark:bg-slate-800 dark:text-white"
                        aria-label="Close preview">✕</button>
            </div>
            <div class="mx-auto aspect-[9/16] h-[min(64vh,520px)] max-w-full overflow-hidden rounded-xl bg-[#101713]">
                <template x-if="modalOpen && modalEmbedUrl">
                    <iframe :src="modalEmbedUrl"
                            class="h-full w-full border-0"
                            allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
                            allowfullscreen></iframe>
                </template>
            </div>
            <div class="mt-3 flex shrink-0 items-center justify-center gap-2.5">
                <a :href="modalExternalUrl" target="_blank" rel="noopener"
                   class="rounded-[10px] bg-[#087447] px-4 py-2 text-xs font-bold text-white hover:bg-[#075b39]">
                    {{ $isBn ? 'ফেসবুকে দেখুন ↗' : 'Open on Facebook ↗' }}
                </a>
                <button type="button" @click="modalOpen = false; modalEmbedUrl = ''"
                        class="rounded-[10px] border border-[#e4ebe6] px-4 py-2 text-xs font-bold dark:border-slate-700">
                    {{ $isBn ? 'বন্ধ করুন' : 'Close' }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function promoBookingCalendar(config) {
        const isBn = config.locale === 'bn';
        const availableDates = Object.keys(config.slotsByDate || {}).sort();
        const defaultDate = (config.initialDate && config.slotsByDate[config.initialDate])
            ? config.initialDate
            : (availableDates[0] || '');

        const initialDateObj = defaultDate ? new Date(defaultDate + 'T00:00:00') : new Date();

        return {
            slotsByDate: config.slotsByDate || {},
            selectedDate: defaultDate,
            selectedTime: (defaultDate && config.initialTime && (config.slotsByDate[defaultDate] || []).includes(config.initialTime))
                ? config.initialTime
                : ((config.slotsByDate[defaultDate] || [])[0] || ''),
            viewYear: initialDateObj.getFullYear(),
            viewMonth: initialDateObj.getMonth(),
            weekDays: isBn
                ? ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি']
                : ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],

            init() {
                if (config.availabilityUrl) {
                    fetch(config.availabilityUrl, { headers: { 'Accept': 'application/json' } })
                        .then(r => r.ok ? r.json() : null)
                        .then(data => {
                            if (data && data.slots_by_date) {
                                this.slotsByDate = data.slots_by_date;
                                if (!this.slotsByDate[this.selectedDate]) {
                                    const first = Object.keys(this.slotsByDate).sort()[0] || '';
                                    this.selectedDate = first;
                                    this.selectedTime = (this.slotsByDate[first] || [])[0] || '';
                                } else if (!(this.slotsByDate[this.selectedDate] || []).includes(this.selectedTime)) {
                                    this.selectedTime = (this.slotsByDate[this.selectedDate] || [])[0] || '';
                                }
                            }
                        })
                        .catch(() => {});
                }
            },

            monthLabel() {
                const dt = new Date(this.viewYear, this.viewMonth, 1);
                return dt.toLocaleDateString(isBn ? 'bn-BD' : 'en-US', { month: 'long', year: 'numeric' });
            },

            prevMonth() {
                if (this.viewMonth === 0) {
                    this.viewMonth = 11;
                    this.viewYear--;
                } else {
                    this.viewMonth--;
                }
            },

            nextMonth() {
                if (this.viewMonth === 11) {
                    this.viewMonth = 0;
                    this.viewYear++;
                } else {
                    this.viewMonth++;
                }
            },

            calendarCells() {
                const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
                const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
                const cells = [];

                for (let i = 0; i < firstDay; i++) {
                    cells.push(null);
                }

                for (let d = 1; d <= daysInMonth; d++) {
                    const mm = String(this.viewMonth + 1).padStart(2, '0');
                    const dd = String(d).padStart(2, '0');
                    const dateStr = `${this.viewYear}-${mm}-${dd}`;
                    const available = Array.isArray(this.slotsByDate[dateStr]) && this.slotsByDate[dateStr].length > 0;
                    cells.push({ day: d, date: dateStr, available });
                }

                return cells;
            },

            selectDate(dateStr) {
                this.selectedDate = dateStr;
                const times = this.availableTimes();
                if (!times.includes(this.selectedTime)) {
                    this.selectedTime = times[0] || '';
                }
            },

            availableTimes() {
                return this.slotsByDate[this.selectedDate] || [];
            },

            formatSlot(slot) {
                const [hhStr, mmStr] = slot.split(':');
                const hh = parseInt(hhStr, 10);
                const h12 = hh % 12 === 0 ? 12 : hh % 12;
                if (isBn) {
                    const period = hh < 12 ? 'সকাল' : (hh < 16 ? 'দুপুর' : (hh < 18 ? 'বিকাল' : 'সন্ধ্যা'));
                    const bnDigits = (s) => s.replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]);
                    return `${period} ${bnDigits(String(h12))}:${bnDigits(mmStr)}`;
                }
                const ampm = hh < 12 ? 'AM' : 'PM';
                return `${h12}:${mmStr} ${ampm}`;
            },

            selectedSummary() {
                if (!this.selectedDate || !this.selectedTime) return '';
                const dt = new Date(this.selectedDate + 'T00:00:00');
                const dateLabel = dt.toLocaleDateString(isBn ? 'bn-BD' : 'en-US', { day: 'numeric', month: 'short' });
                return `${dateLabel} · ${this.formatSlot(this.selectedTime)}`;
            }
        };
    }

    (function () {
        const keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid'];
        const params = new URLSearchParams(window.location.search);

        keys.forEach(function (key) {
            const fromUrl = params.get(key);
            if (fromUrl) {
                try { localStorage.setItem('bnm_' + key, fromUrl); } catch (e) {}
            }
            const el = document.getElementById('field_' + key);
            if (el && !el.value) {
                try {
                    const stored = localStorage.getItem('bnm_' + key);
                    if (stored) el.value = stored;
                } catch (e) {}
            }
        });

        const refEl = document.getElementById('field_referrer_url');
        if (refEl && !refEl.value && document.referrer) {
            refEl.value = document.referrer;
        }

        const form = document.getElementById('promo-registration-form');
        if (form) {
            let started = false;
            form.addEventListener('focusin', function () {
                if (started) return;
                started = true;
                if (typeof fbq === 'function') {
                    fbq('track', 'InitiateCheckout', { content_name: 'Free Business Promotion Registration' });
                }
            });
        }

        @if (session('promo_registered'))
            if (typeof fbq === 'function') {
                fbq('track', 'Lead', {
                    content_name: 'Free Business Promotion',
                    content_category: 'Business Owner Lead'
                });
            }
            if (typeof gtag === 'function') {
                gtag('event', 'generate_lead', {
                    event_category: 'Business Promotion',
                    event_label: @js(session('promo_business_name', 'Business Lead'))
                });
            }
        @endif
    })();
</script>
@endpush
