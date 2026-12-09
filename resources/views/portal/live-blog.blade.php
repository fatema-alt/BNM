@extends('layouts.portal')

@section('title', $liveBlog->title . ' — ' . \App\Support\SiteConfig::name($locale))

@section('content')
    <div class="mx-auto max-w-[900px]">
        <div class="mb-6 rounded-xl border border-[#e3e6e2] bg-white p-6">
            <div class="mb-2 flex items-center gap-2">
                @if($liveBlog->is_live)
                    <span class="inline-flex items-center gap-1.5 rounded bg-[#d11a2a] px-2.5 py-0.5 text-xs font-bold uppercase text-white">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-white"></span>
                        {{ $locale === 'bn' ? 'লাইভ' : 'LIVE' }}
                    </span>
                @endif
                <span class="text-xs text-[#6d746e]">{{ $liveBlog->started_at?->diffForHumans() }}</span>
            </div>
            <h1 class="text-2xl font-bold leading-snug text-[#151816] md:text-3xl">{{ $liveBlog->title }}</h1>
            @if($liveBlog->summary)
                <p class="mt-2 text-sm text-[#4a524c]">{{ $liveBlog->summary }}</p>
            @endif
        </div>

        <div class="space-y-4 border-l-2 border-[#0b5d3b] pl-5">
            @forelse($liveBlog->entries as $entry)
                <article class="rounded-xl border border-[#e3e6e2] bg-white p-5">
                    <div class="mb-2 flex items-center justify-between text-xs text-[#6d746e]">
                        <span class="font-semibold text-[#0b5d3b]">
                            {{ $entry->published_at?->format('H:i · d M') }}
                            @if($entry->is_pinned)
                                &middot; {{ $locale === 'bn' ? 'পিন করা' : 'Pinned' }}
                            @endif
                        </span>
                        @if($entry->author)
                            <span>{{ $entry->author->name }}</span>
                        @endif
                    </div>
                    @if($entry->title)
                        <h2 class="mb-2 text-lg font-bold text-[#151816]">{{ $entry->title }}</h2>
                    @endif
                    <div class="prose prose-sm max-w-none text-[#2b302c]">
                        {!! $entry->body !!}
                    </div>
                </article>
            @empty
                <p class="text-sm text-[#6d746e]">{{ $locale === 'bn' ? 'এখনও কোনো আপডেট যোগ করা হয়নি।' : 'No live updates yet.' }}</p>
            @endforelse
        </div>
    </div>
@endsection
