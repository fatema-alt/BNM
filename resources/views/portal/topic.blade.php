@extends('layouts.portal')

@section('title', $topic->label($locale) . ' — ' . \App\Support\SiteConfig::name($locale))

@section('content')
    <div class="mb-6 border-b-2 border-[#0b5d3b] pb-3">
        <span class="text-xs font-bold uppercase tracking-wider text-[#d11a2a]">{{ $locale === 'bn' ? 'বিশেষ সিরিজ / বিষয়' : 'Topic / Series' }}</span>
        <h1 class="mt-1 text-2xl font-bold text-[#151816] md:text-3xl">{{ $topic->label($locale) }}</h1>
        @if($topic->description($locale))
            <p class="mt-1 text-sm text-[#58605a]">{{ $topic->description($locale) }}</p>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        @forelse($articles as $article)
            <article class="overflow-hidden rounded-xl border border-[#e3e6e2] bg-white">
                <a href="{{ $article->localizedUrl() }}" class="block aspect-[16/10] overflow-hidden bg-gray-100">
                    <img src="{{ $article->imageUrl('medium') }}" alt="{{ $article->image_alt ?: $article->title }}" class="h-full w-full object-cover">
                </a>
                <div class="p-4">
                    <div class="mb-1 text-xs font-semibold text-[#0b5d3b]">{{ $article->category?->label($locale) }}</div>
                    <h2 class="text-base font-bold leading-snug text-[#151816]">
                        <a href="{{ $article->localizedUrl() }}" class="hover:text-[#0b5d3b]">{{ $article->title }}</a>
                    </h2>
                    <div class="mt-2 text-xs text-[#6d746e]">{{ $article->published_at?->diffForHumans() }}</div>
                </div>
            </article>
        @empty
            <p class="col-span-full text-sm text-[#6d746e]">{{ $locale === 'bn' ? 'এই বিষয়ে এখনও কোনো সংবাদ নেই।' : 'No stories in this topic yet.' }}</p>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $articles->links() }}
    </div>
@endsection
