<x-filament-panels::page>
    @vite('resources/js/photocard.js')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@500;600;700&family=Noto+Sans+Bengali:wght@500;700&display=swap" rel="stylesheet">

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Controls --}}
        <div class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 lg:col-span-5">
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">Select Article</label>
                <select wire:model.live="selectedArticleId" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
                    @foreach ($this->articlesList as $item)
                        <option value="{{ $item->id }}">
                            [{{ strtoupper($item->locale) }}] {{ \Illuminate\Support\Str::limit($item->title, 70) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">Card Style</label>
                    <select wire:model.live="theme" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
                        <option value="bnm-green">BNM Flag Green</option>
                        <option value="breaking-red">Breaking News Red</option>
                        <option value="knowledge-slate">Knowledge &amp; History</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">Size / Aspect</label>
                    <select wire:model.live="ratio" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
                        <option value="portrait">Facebook Card (4:5)</option>
                        <option value="landscape">Link / OG Card (16:9)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">Kicker / Tag</label>
                <input type="text" wire:model.live="kickerText" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">Headline Text</label>
                <textarea rows="3" wire:model.live="headlineText" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800"></textarea>
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">Date Line</label>
                <input type="text" wire:model.live="dateText" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            </div>

            <div class="pt-2">
                <button
                    id="bnm-download-btn"
                    type="button"
                    onclick="window.downloadBnmPhotocard(@js($shortCode))"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow hover:bg-emerald-800"
                >
                    Download PNG for Facebook
                </button>
                <p class="mt-2 text-xs text-gray-500">
                    Exports high-resolution 2x PNG with native Bangla shaping ready for @bangladeshnewsmediaofficial.
                </p>
            </div>
        </div>

        {{-- Live Photocard Canvas --}}
        <div class="flex items-start justify-center rounded-xl border border-gray-200 bg-gray-100 p-6 dark:border-gray-700 dark:bg-gray-950 lg:col-span-7">
            @php
                $bgClass = match ($theme) {
                    'breaking-red' => 'background: linear-gradient(160deg, #7F1D1D 0%, #991B1B 60%, #450A0A 100%);',
                    'knowledge-slate' => 'background: linear-gradient(160deg, #0F172A 0%, #1E293B 65%, #064E3B 100%);',
                    default => 'background: linear-gradient(165deg, #064E3B 0%, #022C22 100%);',
                };
                $dimensions = $ratio === 'landscape'
                    ? 'width: 600px; height: 338px;'
                    : 'width: 480px; height: 600px;';
            @endphp

            <div
                id="bnm-photocard-canvas"
                style="{{ $bgClass }} {{ $dimensions }} font-family: 'Hind Siliguri', 'Noto Sans Bengali', sans-serif;"
                class="relative flex flex-col justify-between overflow-hidden rounded-none p-5 text-white shadow-2xl"
            >
                {{-- Top Accent Strip --}}
                <div class="absolute inset-x-0 top-0 h-2 bg-red-600"></div>

                {{-- Brand Header --}}
                <div class="flex items-center justify-between pt-1">
                    <div class="flex items-center gap-2.5">
                        <img src="{{ asset('images/bnm-logo.jpg') }}" alt="BNM" class="h-10 w-10 rounded-full bg-white p-0.5 shadow">
                        <div>
                            <div class="text-sm font-bold tracking-wide text-white">Bangladesh News Media</div>
                            <div class="text-[11px] font-medium text-emerald-200">সত্যের সন্ধানে · দেশের সেবায়</div>
                        </div>
                    </div>
                    <span class="rounded bg-red-600 px-2.5 py-1 text-xs font-bold tracking-wide text-white">
                        {{ $kickerText }}
                    </span>
                </div>

                {{-- Featured Photo --}}
                <div class="my-3 overflow-hidden rounded-lg border-2 border-white/20 bg-black/30 {{ $ratio === 'landscape' ? 'h-32' : 'h-64' }}">
                    <img src="{{ $imageUrl }}" alt="Story photo" class="h-full w-full object-cover">
                </div>

                {{-- Headline --}}
                <div class="space-y-2">
                    <h2 class="{{ $ratio === 'landscape' ? 'text-xl leading-snug' : 'text-2xl leading-snug' }} font-bold text-white drop-shadow">
                        {{ $headlineText }}
                    </h2>
                </div>

                {{-- Footer --}}
                <div class="mt-3 flex items-center justify-between border-t border-white/20 pt-2.5 text-xs text-emerald-100">
                    <span>{{ $dateText }}</span>
                    <span class="font-semibold text-white">bangladeshnewsmedia.net</span>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
