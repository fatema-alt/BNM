@extends('layouts.portal')

@section('title', ($article->seo_title ?: $article->title) . ' | Bangladesh News Media')
@section('meta_description', $article->meta_description ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->body), 155)))
@section('canonical_url', $article->canonical_url ?: url()->current())
@section('og_type', 'article')
@section('og_title', $article->seo_title ?: $article->title)
@section('og_description', $article->meta_description ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->body), 155)))
@section('og_image', url($article->imageUrl()))

@push('head')
    @if($article->include_news_schema !== false)
    @php
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $article->seo_title ?: $article->title,
            'description' => $article->meta_description ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->body), 155)),
            'image' => [url($article->imageUrl())],
            'datePublished' => ($article->published_at ?? $article->created_at)?->toIso8601String(),
            'dateModified' => $article->updated_at?->toIso8601String(),
            'author' => [[
                '@type' => 'Person',
                'name' => $article->author?->displayName($locale) ?? 'BNM Desk',
            ]],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Bangladesh News Media',
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('images/bnm-logo.jpg'),
                ],
            ],
            'inLanguage' => $locale === 'bn' ? 'bn-BD' : 'en',
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
@endpush

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6"
         x-data="{
            fontSize: 18,
            copied: false,
            bookmarked: JSON.parse(localStorage.getItem('bnm_bookmarks') || '[]').includes(@js($article->short_code)),
            toggleBookmark() {
                let list = JSON.parse(localStorage.getItem('bnm_bookmarks') || '[]');
                const code = @js($article->short_code);
                if (list.includes(code)) {
                    list = list.filter(item => item !== code);
                    this.bookmarked = false;
                } else {
                    list.push(code);
                    this.bookmarked = true;
                }
                localStorage.setItem('bnm_bookmarks', JSON.stringify(list));
            },
            copyLink() {
                navigator.clipboard.writeText(window.location.href);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
         }">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            {{-- Main Article Column (~68%) --}}
            <article class="lg:col-span-8">
                @if ($article->category)
                    <a href="{{ $locale === 'en' ? route('en.category', $article->category->slug) : route('bn.category', $article->category->slug) }}"
                       class="inline-block border-b-2 border-emerald-700 pb-0.5 text-sm font-bold text-emerald-800 dark:text-emerald-400">
                        {{ $article->category->label($locale) }}
                    </a>
                @endif

                @if ($article->kicker)
                    <p class="mt-3 text-base font-semibold text-gray-500 dark:text-slate-400">{{ $article->kicker }}</p>
                @endif

                <h1 class="mt-1.5 text-2xl font-extrabold leading-tight text-gray-900 sm:text-4xl dark:text-white">
                    {{ $article->title }}
                </h1>

                @if ($article->subtitle)
                    <p class="mt-3 text-lg leading-relaxed text-gray-600 dark:text-slate-300">{{ $article->subtitle }}</p>
                @endif

                {{-- Byline, Timestamp & Reader Action Toolbar --}}
                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-y border-gray-200 py-3 dark:border-slate-800">
                    <div class="text-xs text-gray-600 dark:text-slate-400">
                        <div class="font-bold text-gray-900 dark:text-slate-200">
                            {{ $article->author?->displayName($locale) }}
                            @if ($article->dateline)
                                · {{ $article->dateline }}
                            @endif
                        </div>
                        <div class="mt-0.5">
                            {{ $locale === 'bn' ? 'প্রকাশ:' : 'Published:' }}
                            {{ \App\Support\BanglaHelper::formatDateTime($article->published_at ?? $article->created_at, $locale) }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 print:hidden">
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener"
                           class="rounded border border-gray-200 px-2.5 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-50 dark:border-slate-700">Facebook</a>
                        <a href="https://api.whatsapp.com/send?text={{ urlencode($article->title . ' ' . url()->current()) }}" target="_blank" rel="noopener"
                           class="rounded border border-gray-200 px-2.5 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-50 dark:border-slate-700">WhatsApp</a>
                        <button type="button" @click="copyLink()"
                                class="rounded border border-gray-200 px-2.5 py-1.5 text-xs font-semibold hover:bg-gray-100 dark:border-slate-700 dark:hover:bg-slate-800">
                            <span x-show="!copied">{{ $locale === 'bn' ? 'লিংক' : 'Copy' }}</span>
                            <span x-show="copied" x-cloak class="text-emerald-600">{{ $locale === 'bn' ? 'কপি হয়েছে' : 'Copied!' }}</span>
                        </button>

                        {{-- Font Size Controls (অ+ / অ-) --}}
                        <button type="button" @click="fontSize = Math.min(26, fontSize + 2)"
                                class="rounded border border-gray-200 px-2.5 py-1.5 text-xs font-bold hover:bg-gray-100 dark:border-slate-700 dark:hover:bg-slate-800">
                            {{ $locale === 'bn' ? 'অ+' : 'A+' }}
                        </button>
                        <button type="button" @click="fontSize = Math.max(14, fontSize - 2)"
                                class="rounded border border-gray-200 px-2.5 py-1.5 text-xs font-bold hover:bg-gray-100 dark:border-slate-700 dark:hover:bg-slate-800">
                            {{ $locale === 'bn' ? 'অ-' : 'A-' }}
                        </button>

                        <button type="button" onclick="window.print()"
                                class="rounded border border-gray-200 px-2.5 py-1.5 text-xs font-semibold hover:bg-gray-100 dark:border-slate-700 dark:hover:bg-slate-800">
                            {{ $locale === 'bn' ? 'প্রিন্ট' : 'Print' }}
                        </button>

                        <button type="button" @click="toggleBookmark()"
                                :class="bookmarked ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200'"
                                class="rounded border px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700">
                            <span x-text="bookmarked ? '★' : '☆'"></span>
                        </button>
                    </div>
                </div>

                {{-- Translation Notice if linked --}}
                @if ($translation)
                    <div class="mt-4 rounded border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs font-semibold text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {{ $locale === 'bn' ? 'এই প্রতিবেদনটি ইংরেজিতেও পড়ুন:' : 'Read this story in Bangla:' }}
                        <a href="{{ $translation->localizedUrl() }}" class="ml-1 underline">{{ $translation->title }}</a>
                    </div>
                @endif

                {{-- Video Embed or Featured Image --}}
                <div class="mt-5">
                    @if (in_array($article->article_type, ['video', 'reel'], true) && $article->embedVideoUrl())
                        <div class="aspect-video overflow-hidden rounded-lg bg-black">
                            <iframe src="{{ $article->embedVideoUrl() }}" class="h-full w-full" allowfullscreen></iframe>
                        </div>
                    @else
                        <figure>
                            <div class="aspect-video overflow-hidden rounded bg-gray-100">
                                <img src="{{ $article->imageUrl('large') }}"
                                     @if ($artSrcset = $article->imageSrcset()) srcset="{{ $artSrcset }}" sizes="(max-width: 1024px) 100vw, 800px" @endif
                                     width="1200" height="675" fetchpriority="high" decoding="async"
                                     alt="{{ $article->image_alt ?: $article->mediaItem?->alt_text ?: $article->title }}" class="h-full w-full object-cover">
                            </div>
                            <figcaption class="mt-2 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2 text-xs text-gray-500 dark:border-slate-800 dark:text-slate-400">
                                <span>{{ $article->featured_image_caption ?: $article->mediaItem?->caption }}</span>
                                <span class="rounded bg-gray-100 px-2 py-0.5 font-semibold text-gray-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $article->photoCreditLine($locale) }}
                                </span>
                            </figcaption>
                        </figure>
                    @endif
                </div>

                {{-- Public Correction / Update Note --}}
                @if (filled($article->correction_note))
                    <div class="mt-5 rounded-lg border-l-4 border-amber-500 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:bg-amber-950/40 dark:text-amber-100">
                        <div class="font-bold">
                            {{ $locale === 'bn' ? 'সংশোধনী / হালনাগাদ' : 'Correction / Update' }}
                            @if ($article->corrected_at)
                                <span class="ml-1 text-xs font-normal opacity-80">({{ \App\Support\BanglaHelper::formatDateTime($article->corrected_at, $locale) }})</span>
                            @endif
                        </div>
                        <p class="mt-1 leading-relaxed">{{ $article->correction_note }}</p>
                    </div>
                @endif

                {{-- Scalable Article Body --}}
                <div class="article-prose mt-6 text-gray-800 dark:text-slate-200" :style="`font-size: ${fontSize}px`">
                    {!! $article->body !!}
                </div>

                @if ($article->source_attribution)
                    <div class="mt-4 rounded border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                        <span class="font-bold">{{ $locale === 'bn' ? 'তথ্যসূত্র:' : 'Source Attribution:' }}</span>
                        @if ($article->source_url)
                            <a href="{{ $article->source_url }}" target="_blank" rel="noopener nofollow" class="underline hover:text-emerald-700">{{ $article->source_attribution }}</a>
                        @else
                            {{ $article->source_attribution }}
                        @endif
                    </div>
                @endif

                {{-- In-Article Ad --}}
                @if ($inArticleAd)
                    <div class="my-6">
                        <x-ad-slot :ad="$inArticleAd" zone="in_article" />
                    </div>
                @endif

                {{-- Topic Tags --}}
                @if ($article->tags->isNotEmpty())
                    <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-gray-200 pt-4 dark:border-slate-800">
                        <span class="text-xs font-bold text-gray-500">{{ $locale === 'bn' ? 'আরও পড়ুন:' : 'Topics:' }}</span>
                        @foreach ($article->tags as $tag)
                            <a href="{{ $locale === 'en' ? route('en.tag', $tag->slug) : route('bn.tag', $tag->slug) }}"
                               class="rounded border border-gray-200 bg-gray-50 px-3 py-1 text-xs font-semibold text-gray-700 hover:border-emerald-700 hover:text-emerald-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                {{ $tag->label($locale) }}
                            </a>
                        @endforeach
                    </div>
                @endif

                {{-- Related Stories Grid --}}
                @if ($related->isNotEmpty())
                    <section class="mt-10 border-t-2 border-emerald-700 pt-4">
                        <h2 class="mb-4 text-lg font-extrabold text-gray-900 dark:text-white">
                            {{ $locale === 'bn' ? 'এ সম্পর্কিত আরও খবর' : 'Related Stories' }}
                        </h2>
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            @foreach ($related as $item)
                                <a href="{{ $item->localizedUrl() }}" class="group flex items-start gap-3">
                                    <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" class="h-20 w-28 shrink-0 rounded object-cover" loading="lazy">
                                    <div>
                                        <h3 class="line-clamp-3 text-sm font-bold leading-snug text-gray-900 group-hover:text-emerald-700 dark:text-slate-100">
                                            {{ $item->title }}
                                        </h3>
                                        <div class="mt-1 text-[11px] text-gray-400">
                                            {{ \App\Support\BanglaHelper::relativeTime($item->published_at, $locale) }}
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Reader Comments (Shown ONLY when enabled in Admin) --}}
                @if ($commentsEnabled ?? false)
                    <section class="mt-10 border-t-2 border-[#0a6b3d] pt-5">
                        <h2 class="mb-4 text-lg font-extrabold text-gray-900 dark:text-white">
                            {{ $locale === 'bn' ? 'পাঠকের মন্তব্য' : 'Reader Comments' }}
                        </h2>

                        @if (session('comment_success'))
                            <div class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                                {{ session('comment_success') }}
                            </div>
                        @endif

                        <form action="{{ route('comments.store') }}" method="POST" class="mb-6 space-y-3 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-slate-800 dark:bg-slate-900">
                            @csrf
                            <input type="hidden" name="article_id" value="{{ $article->id }}">
                            <input type="hidden" name="locale" value="{{ $locale }}">
                            <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <input type="text" name="author_name" required placeholder="{{ $locale === 'bn' ? 'আপনার নাম *' : 'Your name *' }}"
                                       class="rounded border border-gray-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                                <input type="email" name="author_email" placeholder="{{ $locale === 'bn' ? 'ইমেইল (ঐচ্ছিক)' : 'Email (optional)' }}"
                                       class="rounded border border-gray-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                            </div>
                            <textarea name="body" rows="3" required placeholder="{{ $locale === 'bn' ? 'আপনার মতামত লিখুন...' : 'Write your comment...' }}"
                                      class="w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <button type="submit" class="rounded bg-[#0a6b3d] px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">
                                {{ $locale === 'bn' ? 'মন্তব্য পাঠান' : 'Post Comment' }}
                            </button>
                        </form>

                        <div class="space-y-3">
                            @forelse ($approvedComments as $comment)
                                <div class="rounded-lg border border-gray-200 p-3.5 dark:border-slate-800">
                                    <div class="flex items-center justify-between text-xs text-gray-500">
                                        <span class="font-bold text-gray-900 dark:text-slate-200">{{ $comment->author_name }}</span>
                                        <span>{{ \App\Support\BanglaHelper::relativeTime($comment->created_at, $locale) }}</span>
                                    </div>
                                    <p class="mt-1.5 text-sm text-gray-700 dark:text-slate-300">{{ $comment->body }}</p>
                                </div>
                            @empty
                                <p class="text-xs text-gray-500">{{ $locale === 'bn' ? 'এখনো কোনো মন্তব্য নেই।' : 'No comments yet.' }}</p>
                            @endforelse
                        </div>
                    </section>
                @endif
            </article>

            {{-- Right Sidebar (~32%) --}}
            <aside class="space-y-6 lg:col-span-4">
                <x-ad-slot :ad="$sidebarAd" zone="sidebar_top" />

                <div class="rounded border border-gray-200 p-4 dark:border-slate-800">
                    <h2 class="mb-3 border-b-2 border-red-600 pb-2 text-base font-extrabold text-gray-900 dark:text-white">
                        {{ $locale === 'bn' ? 'সর্বশেষ সংবাদ' : 'Latest News' }}
                    </h2>
                    <div class="divide-y divide-gray-100 dark:divide-slate-800">
                        @foreach ($sidebarStories as $side)
                            <a href="{{ $side->localizedUrl() }}" class="group flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0 flex-1">
                                    <h3 class="line-clamp-2 text-sm font-bold leading-snug text-gray-900 group-hover:text-emerald-700 dark:text-slate-100">
                                        {{ $side->title }}
                                    </h3>
                                    <div class="mt-1 text-[11px] text-gray-400">
                                        {{ \App\Support\BanglaHelper::relativeTime($side->published_at, $locale) }}
                                    </div>
                                </div>
                                <img src="{{ $side->imageUrl() }}" alt="{{ $side->title }}" class="h-14 w-20 shrink-0 rounded object-cover" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
