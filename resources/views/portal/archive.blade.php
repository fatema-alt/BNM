@extends('layouts.portal')

@section('title', $pageTitle . ' | Bangladesh News Media')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6">
        <div class="mb-6 border-b-2 border-emerald-700 pb-3">
            <h1 class="text-2xl font-extrabold text-gray-900 sm:text-3xl dark:text-white">{{ $pageTitle }}</h1>
            @if (! empty($pageSubtitle))
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">{{ $pageSubtitle }}</p>
            @endif
        </div>

        @if (isset($searchQuery))
            <form action="{{ $locale === 'en' ? route('en.search') : route('bn.search') }}" method="GET" class="mb-6 flex gap-2">
                <input type="text" name="q" value="{{ $searchQuery }}"
                       placeholder="{{ $locale === 'bn' ? 'শিরোনাম বা বিষয় লিখে খুঁজুন...' : 'Search headlines or topics...' }}"
                       class="w-full rounded border border-gray-300 px-4 py-2.5 text-sm focus:border-emerald-700 focus:outline-none dark:border-slate-700 dark:bg-slate-900">
                <button type="submit" class="rounded bg-emerald-700 px-6 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                    {{ $locale === 'bn' ? 'খুঁজুন' : 'Search' }}
                </button>
            </form>
        @endif

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            <div class="lg:col-span-8">
                @if ($articles->isEmpty())
                    <div class="rounded-lg border border-gray-200 p-10 text-center text-sm text-gray-500 dark:border-slate-800">
                        {{ $locale === 'bn' ? 'এই বিভাগে এখনো কোনো সংবাদ প্রকাশিত হয়নি।' : 'No stories published in this section yet.' }}
                    </div>
                @else
                    <div class="divide-y divide-gray-200 dark:divide-slate-800">
                        @foreach ($articles as $article)
                            <article class="py-5 first:pt-0">
                                <a href="{{ $article->localizedUrl() }}" class="group grid grid-cols-1 gap-4 sm:grid-cols-12">
                                    <div class="aspect-video overflow-hidden rounded bg-gray-100 sm:col-span-4">
                                        <img src="{{ $article->imageUrl() }}" alt="{{ $article->title }}" class="h-full w-full object-cover transition group-hover:scale-105" loading="lazy">
                                    </div>
                                    <div class="sm:col-span-8">
                                        @if ($article->kicker)
                                            <span class="text-xs font-bold text-red-600">{{ $article->kicker }}</span>
                                        @endif
                                        <h2 class="mt-0.5 text-lg font-bold leading-snug text-gray-900 group-hover:text-emerald-700 dark:text-white">
                                            {{ $article->title }}
                                        </h2>
                                        @if ($article->excerpt)
                                            <p class="mt-2 line-clamp-2 text-sm text-gray-600 dark:text-slate-400">
                                                {{ $article->excerpt }}
                                            </p>
                                        @endif
                                        <div class="mt-2 text-xs text-gray-400">
                                            {{ $article->category?->label($locale) }} · {{ \App\Support\BanglaHelper::relativeTime($article->published_at, $locale) }}
                                        </div>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $articles->links() }}
                    </div>
                @endif
            </div>

            <aside class="space-y-6 lg:col-span-4">
                <x-ad-slot :ad="$sidebarAd" zone="sidebar_top" />
                <livewire:ranked-feed-widget :locale="$locale" />
            </aside>
        </div>
    </div>
@endsection
