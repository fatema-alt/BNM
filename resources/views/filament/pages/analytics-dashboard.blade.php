<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">Today's Views</div>
            <div class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($todayViews) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">Last 7 Days Views</div>
            <div class="mt-2 text-3xl font-bold text-blue-600">{{ number_format($weekViews) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900 lg:col-span-2">
            <h3 class="mb-3 text-base font-bold">Top Articles (7 Days)</h3>
            <div class="space-y-2 text-sm">
                @forelse($topArticles as $row)
                    <div class="flex items-center justify-between border-b border-gray-100 pb-2 dark:border-gray-800">
                        <span class="truncate pr-4">{{ $row->article?->title ?? 'Deleted Article' }}</span>
                        <span class="font-semibold">{{ number_format($row->total_views) }}</span>
                    </div>
                @empty
                    <p class="text-gray-500">No view data recorded yet.</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="mb-3 text-base font-bold">Top Categories (7 Days)</h3>
                <div class="space-y-2 text-sm">
                    @forelse($topCategories as $row)
                        <div class="flex items-center justify-between">
                            <span>{{ $row->category?->name_bn ?? 'Unknown' }}</span>
                            <span class="font-semibold">{{ number_format($row->total_views) }}</span>
                        </div>
                    @empty
                        <p class="text-gray-500">No data yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="mb-3 text-base font-bold">Traffic Sources (7 Days)</h3>
                <div class="space-y-2 text-sm">
                    @forelse($trafficSources as $row)
                        <div class="flex items-center justify-between">
                            <span class="capitalize">{{ $row->source }}</span>
                            <span class="font-semibold">{{ number_format($row->total_views) }}</span>
                        </div>
                    @empty
                        <p class="text-gray-500">No data yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <form wire:submit="saveTracking" class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
        <h3 class="mb-4 text-base font-bold">Google Analytics 4 &amp; Plausible Connection</h3>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-semibold">GA4 Measurement ID (e.g. G-XXXXXXXXXX)</label>
                <input type="text" wire:model="ga4MeasurementId" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" placeholder="G-XXXXXXXXXX">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Plausible Domain (e.g. bangladeshnewsmedia.net)</label>
                <input type="text" wire:model="plausibleDomain" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" placeholder="bangladeshnewsmedia.net">
            </div>
        </div>
        <div class="mt-4">
            <x-filament::button type="submit">Save Analytics Settings</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
