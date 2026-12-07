<x-filament-panels::page>
    @php($stats = $this->stats)

    {{-- Master AI Newsroom Status Banner --}}
    @if (! $this->isAiEnabled)
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/50 dark:text-red-200">
            AI Newsroom is currently <strong>TURNED OFF (Paused)</strong>. Automatic scanning, AI writing, and auto-publishing are paused until you click <strong>Turn ON AI Newsroom</strong> above.
        </div>
    @else
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
            AI Newsroom is <strong>ACTIVE</strong>. Use the <strong>Turn OFF AI Newsroom</strong> button above anytime to pause all automation.
        </div>
    @endif

    {{-- Filters --}}
    <div class="mb-6 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900 sm:grid-cols-3">
        <div>
            <label class="mb-1 block text-xs font-semibold text-gray-500">Date Range</label>
            <select wire:model.live="dateRange" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
                <option value="today">Today</option>
                <option value="7d">Last 7 Days</option>
                <option value="30d">Last 30 Days</option>
                <option value="all">All Time</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-gray-500">Source</label>
            <select wire:model.live="sourceFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
                <option value="">All Sources</option>
                @foreach ($this->sourcesList as $src)
                    <option value="{{ $src->id }}">{{ $src->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-gray-500">Processing Status</label>
            <select wire:model.live="statusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
                <option value="all">All Statuses</option>
                <option value="published">Published</option>
                <option value="review_hold">Review Hold</option>
                <option value="exception">Exception</option>
                <option value="metadata_only">Metadata Only</option>
                <option value="failed">Failed</option>
            </select>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs text-gray-500">Sources (Active / Total)</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $stats['active_sources'] }} / {{ $stats['total_sources'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs text-gray-500">Detected Today / Processed</div>
            <div class="mt-1 text-2xl font-bold">{{ $stats['detected_today'] }} / {{ $stats['processed'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs text-gray-500">Auto-Published</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $stats['published'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs text-gray-500">Awaiting Verification (Exceptions)</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $stats['awaiting_verification'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs text-gray-500">Duplicates Prevented</div>
            <div class="mt-1 text-2xl font-bold">{{ $stats['duplicates'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs text-gray-500">Failed Jobs</div>
            <div class="mt-1 text-2xl font-bold text-red-600">{{ $stats['failed_jobs'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs text-gray-500">AI Tokens / Images</div>
            <div class="mt-1 text-2xl font-bold">{{ number_format($stats['tokens_used']) }} / {{ $stats['images_generated'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs text-gray-500">Estimated API Cost</div>
            <div class="mt-1 text-2xl font-bold">${{ number_format($stats['estimated_cost_usd'], 4) }}</div>
        </div>
    </div>

    {{-- Recent Automation Activities --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
        <div class="border-b border-gray-200 px-4 py-3 font-bold dark:border-gray-700">Recent Automation Activities</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2.5">Source</th>
                        <th class="px-4 py-2.5">Headline</th>
                        <th class="px-4 py-2.5">Provider / Model</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Cost</th>
                        <th class="px-4 py-2.5">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($this->recentLogs as $log)
                        <tr>
                            <td class="px-4 py-2.5 font-medium">{{ $log->source?->name ?? '—' }}</td>
                            <td class="px-4 py-2.5">{{ \Illuminate\Support\Str::limit($log->generated_headline ?: $log->original_headline, 55) }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">{{ $log->ai_provider }} / {{ $log->ai_model }}</td>
                            <td class="px-4 py-2.5">
                                <span class="rounded px-2 py-0.5 text-xs font-semibold {{ $log->publishing_status === 'published' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $log->publishing_status }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-xs">${{ number_format((float) $log->cost_estimate_usd, 4) }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">{{ $log->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-xs text-gray-500">No automation logs yet. Add a News Source and click "Scan Active Sources Now".</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
