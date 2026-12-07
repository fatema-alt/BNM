@props(['ad' => null, 'zone' => 'sidebar_top'])

@php
    $minHeight = match ($zone) {
        'header_banner' => 'min-h-[90px]',
        'sidebar_top' => 'min-h-[250px]',
        default => 'min-h-[100px]',
    };
@endphp

@if ($ad)
    <div class="overflow-hidden rounded border border-gray-200 bg-gray-50 p-1.5 text-center dark:border-slate-800 dark:bg-slate-900 {{ $minHeight }}">
        <div class="mb-1 text-[10px] uppercase tracking-wider text-gray-400">বিজ্ঞাপন · Advertisement</div>
        @if ($ad->type === 'html_script' && filled($ad->code_snippet))
            {!! $ad->code_snippet !!}
        @elseif ($ad->imageUrl())
            <a href="{{ $ad->target_url ?: '#' }}" target="_blank" rel="noopener sponsored" class="inline-block">
                <img src="{{ $ad->imageUrl() }}" alt="{{ $ad->title }}" class="mx-auto max-w-full rounded" loading="lazy">
            </a>
        @endif
    </div>
@endif
