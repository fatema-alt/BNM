<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Greeting & Quick Action Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white">
                    {{ $greeting }}, {{ $user?->name ?? 'Editor' }}
                </h2>
                <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                    {{ now()->format('l, j F Y') }} &middot;
                    <span class="font-medium text-emerald-600 dark:text-emerald-400">{{ ucfirst(str_replace('_', ' ', (string) ($user?->role ?? 'Editor'))) }}</span>
                    &middot; {{ $draftsCount }} draft(s) in queue
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ url('/admin/articles/create') }}"
                   class="inline-flex min-h-[40px] items-center rounded-lg bg-emerald-500 px-4 text-sm font-semibold text-gray-950 transition hover:bg-emerald-400">
                    + New Article
                </a>
                <a href="{{ url('/admin/breaking-tickers') }}"
                   class="inline-flex min-h-[40px] items-center rounded-lg border border-gray-200 bg-white px-3.5 text-sm font-semibold text-red-600 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-red-400 dark:hover:bg-gray-800">
                    Breaking News
                </a>
                <a href="{{ url('/admin/photocard-studio') }}"
                   class="inline-flex min-h-[40px] items-center rounded-lg border border-gray-200 bg-white px-3.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                    Photocard
                </a>
                <button type="button" wire:click="scanSourcesNow"
                        class="inline-flex min-h-[40px] items-center rounded-lg border border-gray-200 bg-white px-3.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                    Scan Sources Now
                </button>
                <a href="{{ url('/') }}" target="_blank"
                   class="inline-flex min-h-[40px] items-center rounded-lg border border-gray-200 bg-white px-3.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                    View Site ↗
                </a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Published today</div>
                <div class="mt-1 text-3xl font-bold text-gray-950 dark:text-white">{{ number_format($publishedToday) }}</div>
                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $aiPublishedToday }} AI-assisted, {{ $reporterPublishedToday }} reporters
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Views today (7d: {{ number_format($views7d) }})</div>
                <div class="mt-1 text-3xl font-bold text-gray-950 dark:text-white">{{ number_format($viewsToday) }}</div>
                <div class="mt-1 text-xs font-medium {{ $viewsDeltaPct >= 0 ? 'text-emerald-500' : 'text-red-400' }}">
                    {{ $viewsDeltaPct >= 0 ? '+' : '' }}{{ $viewsDeltaPct }}% vs yesterday
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Open exceptions</div>
                <div class="mt-1 text-3xl font-bold {{ $openExceptions > 0 ? 'text-amber-500' : 'text-emerald-500' }}">{{ $openExceptions }}</div>
                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    @if($oldestException)
                        Oldest waiting {{ $oldestException->created_at?->diffForHumans(short: true) }}
                    @else
                        All verification queues clear
                    @endif
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">AI budget used (month)</div>
                <div class="mt-1 text-3xl font-bold text-gray-950 dark:text-white">
                    ${{ number_format($monthlySpend, 2) }} <span class="text-base font-normal text-gray-400">/ ${{ number_format($monthlyBudget, 0) }}</span>
                </div>
                <div class="mt-2.5 h-1.5 w-full rounded-full bg-gray-200 dark:bg-gray-800">
                    <div class="h-1.5 rounded-full {{ $budgetPct > 85 ? 'bg-red-500' : 'bg-emerald-500' }}" style="width: {{ $budgetPct }}%"></div>
                </div>
            </div>
        </div>

        {{-- Needs Attention + Top Articles Today --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Needs attention</h3>
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($attentionItems as $item)
                        <a href="{{ $item['url'] }}" class="flex items-center justify-between gap-3 py-3 text-sm transition hover:opacity-80">
                            <span class="text-gray-700 dark:text-gray-200">{{ $item['text'] }}</span>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item['tone'] === 'red' ? 'bg-red-500/15 text-red-500' : 'bg-amber-500/15 text-amber-500' }}">
                                {{ $item['badge'] }}
                            </span>
                        </a>
                    @empty
                        <div class="py-4 text-sm text-emerald-600 dark:text-emerald-400">
                            All queues and feeds are healthy. No urgent items right now.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Top articles today</h3>
                    <a href="{{ url('/admin/analytics-dashboard') }}" class="text-xs font-semibold text-emerald-500 hover:underline">Full Analytics →</a>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($topArticles as $idx => $article)
                        <a href="{{ $article['url'] }}" class="flex items-center justify-between gap-3 py-3 text-sm transition hover:opacity-80">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="w-4 shrink-0 text-xs font-semibold text-gray-400">{{ $idx + 1 }}</span>
                                <span class="truncate text-gray-800 dark:text-gray-100">{{ $article['title'] }}</span>
                            </div>
                            <span class="shrink-0 text-xs font-medium text-gray-500 dark:text-gray-400">
                                {{ number_format($article['views']) }} views
                            </span>
                        </a>
                    @empty
                        <div class="py-4 text-sm text-gray-500">No published articles yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Audience, Growth & Recent Activity --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Traffic sources (7 days)</h3>
                <div class="space-y-2.5 text-sm">
                    @forelse($trafficSources as $src)
                        <div class="flex items-center justify-between">
                            <span class="capitalize text-gray-700 dark:text-gray-300">{{ $src->source }}</span>
                            <span class="font-semibold text-gray-950 dark:text-white">{{ number_format($src->total_views) }}</span>
                        </div>
                    @empty
                        <div class="text-xs text-gray-500">Traffic source breakdown will populate as readers visit articles.</div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">Engagement &amp; Growth</h3>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <a href="{{ url('/admin/newsletter-subscribers') }}" class="rounded-lg border border-gray-100 p-3 hover:border-emerald-500 dark:border-gray-800">
                        <div class="text-xs text-gray-500">Subscribers</div>
                        <div class="mt-0.5 text-xl font-bold text-gray-950 dark:text-white">{{ number_format($subscribersCount) }}</div>
                    </a>
                    <a href="{{ url('/admin/polls') }}" class="rounded-lg border border-gray-100 p-3 hover:border-emerald-500 dark:border-gray-800">
                        <div class="text-xs text-gray-500">Active Polls</div>
                        <div class="mt-0.5 text-xl font-bold text-gray-950 dark:text-white">{{ $activePollsCount }}</div>
                    </a>
                    <a href="{{ url('/admin/live-blogs') }}" class="rounded-lg border border-gray-100 p-3 hover:border-emerald-500 dark:border-gray-800">
                        <div class="text-xs text-gray-500">Live Blogs</div>
                        <div class="mt-0.5 text-xl font-bold text-gray-950 dark:text-white">{{ $liveBlogsCount }}</div>
                    </a>
                    <a href="{{ url('/admin/redirect-rules') }}" class="rounded-lg border border-gray-100 p-3 hover:border-emerald-500 dark:border-gray-800">
                        <div class="text-xs text-gray-500">301 Redirects</div>
                        <div class="mt-0.5 text-xl font-bold text-gray-950 dark:text-white">{{ $redirectsCount }}</div>
                    </a>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Recent activity</h3>
                    <a href="{{ url('/admin/audit-logs') }}" class="text-xs font-semibold text-emerald-500 hover:underline">Audit Log →</a>
                </div>
                <div class="space-y-2.5 text-xs">
                    @forelse($recentAudit as $log)
                        <div class="flex items-center justify-between gap-2 border-b border-gray-100 pb-2 last:border-0 dark:border-gray-800">
                            <span class="truncate text-gray-700 dark:text-gray-300">
                                <strong>{{ $log->user?->name ?? 'System' }}</strong>: {{ str_replace('_', ' ', $log->action) }}
                            </span>
                            <span class="shrink-0 text-gray-400">{{ $log->created_at?->diffForHumans(short: true) }}</span>
                        </div>
                    @empty
                        <div class="text-gray-500">No recent activity logged yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Live Site Health --}}
        <div class="rounded-xl border border-gray-200 bg-white px-5 py-4 dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-gray-500 dark:text-gray-400">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-semibold text-gray-950 dark:text-white">Live site health</span>
                    <span>&middot;</span>
                    <span>Feeds active: <strong class="text-gray-800 dark:text-gray-200">{{ $activeSources }} of {{ $totalSources }}</strong></span>
                    <span>&middot;</span>
                    <span>AI Newsroom: <strong class="{{ $aiEnabled ? 'text-emerald-500' : 'text-amber-500' }}">{{ $aiEnabled ? 'Enabled' : 'Paused' }}</strong></span>
                    <span>&middot;</span>
                    <span>Facebook Auto-Share: <strong class="text-gray-800 dark:text-gray-200">{{ $fbAutoShare ? 'Connected' : 'Off' }}</strong></span>
                    <span>&middot;</span>
                    <span>Web Push: <strong class="text-gray-800 dark:text-gray-200">{{ $onesignalEnabled ? 'Enabled' : 'Off' }}</strong></span>
                    <span>&middot;</span>
                    <span>Comments: <strong class="text-gray-800 dark:text-gray-200">{{ $commentsEnabled ? 'On (Moderated)' : 'Off' }}</strong></span>
                </div>
                <span class="text-emerald-500 font-semibold">AutoSchemaMigrator Ready</span>
            </div>
        </div>
    </div>
</x-filament-panels::page>
