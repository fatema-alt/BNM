<x-filament-panels::page>
    <style>
        .bnm-dash { display: flex; flex-direction: column; gap: 22px; font-family: Inter, "Noto Sans Bengali", system-ui, sans-serif; }
        .bnm-dash-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
        .bnm-dash-title { margin: 0; font-size: 26px; font-weight: 700; color: #f4f4f5; letter-spacing: -0.02em; }
        .bnm-dash-sub { margin-top: 4px; font-size: 13px; color: #a1a1aa; }
        .bnm-dash-role { color: #34d399; font-weight: 600; }
        .bnm-actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .bnm-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            min-height: 40px; padding: 0 15px; border-radius: 8px; font-size: 13px; font-weight: 600;
            border: 1px solid #33333a; background: #16161a; color: #f4f4f5; text-decoration: none; cursor: pointer;
            transition: background 0.15s, border-color 0.15s;
        }
        .bnm-btn:hover { background: #1e1e24; border-color: #4b4b55; }
        .bnm-btn-pri { background: #34d399; border-color: #34d399; color: #04130d; }
        .bnm-btn-pri:hover { background: #10b981; border-color: #10b981; }
        .bnm-btn-danger { color: #f87171; border-color: rgba(248, 113, 113, 0.3); }
        .bnm-btn-danger:hover { background: rgba(248, 113, 113, 0.1); }
        .bnm-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
        .bnm-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .bnm-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        @media (max-width: 1100px) { .bnm-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .bnm-grid-3 { grid-template-columns: 1fr; } }
        @media (max-width: 760px) { .bnm-grid-4, .bnm-grid-2 { grid-template-columns: 1fr; } }
        .bnm-card { background: #121214; border: 1px solid #26262b; border-radius: 12px; padding: 20px; }
        .bnm-card-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .bnm-card h3 { margin: 0; font-size: 15px; font-weight: 600; color: #f4f4f5; }
        .bnm-kpi-label { font-size: 13px; color: #a1a1aa; }
        .bnm-kpi-val { margin-top: 6px; font-size: 32px; font-weight: 700; color: #f4f4f5; line-height: 1.15; }
        .bnm-kpi-sub { margin-top: 6px; font-size: 12px; color: #a1a1aa; }
        .bnm-progress { height: 6px; width: 100%; background: #26262b; border-radius: 999px; margin-top: 10px; overflow: hidden; }
        .bnm-progress-bar { height: 100%; border-radius: 999px; background: #34d399; }
        .bnm-row {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 11px 0; border-top: 1px solid #26262b; font-size: 14px; color: #e4e4e7; text-decoration: none;
        }
        .bnm-row:first-child { border-top: none; padding-top: 4px; }
        .bnm-row:hover { color: #34d399; }
        .bnm-pill { font-size: 11px; padding: 3px 10px; border-radius: 999px; font-weight: 600; white-space: nowrap; }
        .bnm-pill-amber { background: #3a2a0a; color: #fbbf24; }
        .bnm-pill-red { background: #3a1414; color: #f87171; }
        .bnm-mini-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .bnm-mini-box {
            display: block; padding: 12px; border-radius: 8px; border: 1px solid #26262b;
            background: #16161a; text-decoration: none; transition: border-color 0.15s;
        }
        .bnm-mini-box:hover { border-color: #34d399; }
        .bnm-health {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
            background: #121214; border: 1px solid #26262b; border-radius: 12px; padding: 14px 20px; font-size: 13px; color: #a1a1aa;
        }
        .bnm-health strong { color: #f4f4f5; }
    </style>

    <div class="bnm-dash">
        {{-- Greeting & Quick Action Bar --}}
        <div class="bnm-dash-head">
            <div>
                <h2 class="bnm-dash-title">{{ $greeting }}, {{ $user?->name ?? 'Editor' }}</h2>
                <div class="bnm-dash-sub">
                    {{ now()->format('l, j F Y') }} &middot;
                    <span class="bnm-dash-role">{{ ucfirst(str_replace('_', ' ', (string) ($user?->role ?? 'Editor'))) }}</span>
                    &middot; {{ $draftsCount }} draft(s) in queue
                </div>
            </div>

            <div class="bnm-actions">
                <a href="{{ url('/admin/articles/create') }}" class="bnm-btn bnm-btn-pri">+ New Article</a>
                <a href="{{ url('/admin/breaking-tickers') }}" class="bnm-btn bnm-btn-danger">Breaking News</a>
                <a href="{{ url('/admin/photocard-studio') }}" class="bnm-btn">Photocard</a>
                <button type="button" wire:click="scanSourcesNow" class="bnm-btn">Scan Sources Now</button>
                <a href="{{ url('/') }}" target="_blank" class="bnm-btn">View Site ↗</a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="bnm-grid-4">
            <div class="bnm-card">
                <div class="bnm-kpi-label">Published today</div>
                <div class="bnm-kpi-val">{{ number_format($publishedToday) }}</div>
                <div class="bnm-kpi-sub">{{ $aiPublishedToday }} AI-assisted, {{ $reporterPublishedToday }} reporters</div>
            </div>

            <div class="bnm-card">
                <div class="bnm-kpi-label">Views today (7d: {{ number_format($views7d) }})</div>
                <div class="bnm-kpi-val">{{ number_format($viewsToday) }}</div>
                <div class="bnm-kpi-sub" style="color: {{ $viewsDeltaPct >= 0 ? '#34d399' : '#f87171' }}; font-weight: 600;">
                    {{ $viewsDeltaPct >= 0 ? '+' : '' }}{{ $viewsDeltaPct }}% vs yesterday
                </div>
            </div>

            <div class="bnm-card">
                <div class="bnm-kpi-label">Open exceptions</div>
                <div class="bnm-kpi-val" style="color: {{ $openExceptions > 0 ? '#fbbf24' : '#34d399' }};">{{ $openExceptions }}</div>
                <div class="bnm-kpi-sub">
                    @if($oldestException)
                        Oldest waiting {{ $oldestException->created_at?->diffForHumans(short: true) }}
                    @else
                        All verification queues clear
                    @endif
                </div>
            </div>

            <div class="bnm-card">
                <div class="bnm-kpi-label">AI budget used (month)</div>
                <div class="bnm-kpi-val">
                    ${{ number_format($monthlySpend, 2) }} <span style="font-size: 16px; font-weight: 400; color: #a1a1aa;">/ ${{ number_format($monthlyBudget, 0) }}</span>
                </div>
                <div class="bnm-progress">
                    <div class="bnm-progress-bar" style="width: {{ $budgetPct }}%; background: {{ $budgetPct > 85 ? '#f87171' : '#34d399' }};"></div>
                </div>
            </div>
        </div>

        {{-- Needs Attention + Top Articles Today --}}
        <div class="bnm-grid-2">
            <div class="bnm-card">
                <div class="bnm-card-head">
                    <h3>Needs attention</h3>
                </div>
                <div>
                    @forelse($attentionItems as $item)
                        <a href="{{ $item['url'] }}" class="bnm-row">
                            <span>{{ $item['text'] }}</span>
                            <span class="bnm-pill {{ $item['tone'] === 'red' ? 'bnm-pill-red' : 'bnm-pill-amber' }}">
                                {{ $item['badge'] }}
                            </span>
                        </a>
                    @empty
                        <div style="padding: 12px 0; font-size: 14px; color: #34d399;">
                            All queues and feeds are healthy. No urgent items right now.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="bnm-card">
                <div class="bnm-card-head">
                    <h3>Top articles today</h3>
                    <a href="{{ url('/admin/analytics-dashboard') }}" style="font-size: 12px; font-weight: 600; color: #34d399; text-decoration: none;">Full Analytics →</a>
                </div>
                <div>
                    @forelse($topArticles as $idx => $article)
                        <a href="{{ $article['url'] }}" class="bnm-row">
                            <span style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                                <span style="color: #71717a; font-weight: 600; width: 18px; flex-shrink: 0;">{{ $idx + 1 }}</span>
                                <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $article['title'] }}</span>
                            </span>
                            <span style="color: #a1a1aa; font-size: 12px; flex-shrink: 0;">{{ number_format($article['views']) }} views</span>
                        </a>
                    @empty
                        <div style="padding: 12px 0; font-size: 14px; color: #a1a1aa;">No published articles yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Traffic Sources, Engagement & Recent Activity --}}
        <div class="bnm-grid-3">
            <div class="bnm-card">
                <div class="bnm-card-head">
                    <h3>Traffic sources (7 days)</h3>
                </div>
                <div>
                    @forelse($trafficSources as $src)
                        <div class="bnm-row">
                            <span style="text-transform: capitalize;">{{ $src->source }}</span>
                            <strong>{{ number_format($src->total_views) }}</strong>
                        </div>
                    @empty
                        <div style="font-size: 13px; color: #a1a1aa;">Traffic source breakdown will populate as readers visit articles.</div>
                    @endforelse
                </div>
            </div>

            <div class="bnm-card">
                <div class="bnm-card-head">
                    <h3>Engagement &amp; Growth</h3>
                </div>
                <div class="bnm-mini-grid">
                    <a href="{{ url('/admin/newsletter-subscribers') }}" class="bnm-mini-box">
                        <div class="bnm-kpi-label">Subscribers</div>
                        <div style="font-size: 22px; font-weight: 700; color: #f4f4f5; margin-top: 2px;">{{ number_format($subscribersCount) }}</div>
                    </a>
                    <a href="{{ url('/admin/polls') }}" class="bnm-mini-box">
                        <div class="bnm-kpi-label">Active Polls</div>
                        <div style="font-size: 22px; font-weight: 700; color: #f4f4f5; margin-top: 2px;">{{ $activePollsCount }}</div>
                    </a>
                    <a href="{{ url('/admin/live-blogs') }}" class="bnm-mini-box">
                        <div class="bnm-kpi-label">Live Blogs</div>
                        <div style="font-size: 22px; font-weight: 700; color: #f4f4f5; margin-top: 2px;">{{ $liveBlogsCount }}</div>
                    </a>
                    <a href="{{ url('/admin/redirect-rules') }}" class="bnm-mini-box">
                        <div class="bnm-kpi-label">301 Redirects</div>
                        <div style="font-size: 22px; font-weight: 700; color: #f4f4f5; margin-top: 2px;">{{ $redirectsCount }}</div>
                    </a>
                </div>
            </div>

            <div class="bnm-card">
                <div class="bnm-card-head">
                    <h3>Recent activity</h3>
                    <a href="{{ url('/admin/audit-logs') }}" style="font-size: 12px; font-weight: 600; color: #34d399; text-decoration: none;">Audit Log →</a>
                </div>
                <div>
                    @forelse($recentAudit as $log)
                        <div class="bnm-row" style="font-size: 12px;">
                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <strong>{{ $log->user?->name ?? 'System' }}</strong>: {{ str_replace('_', ' ', $log->action) }}
                            </span>
                            <span style="color: #71717a; flex-shrink: 0;">{{ $log->created_at?->diffForHumans(short: true) }}</span>
                        </div>
                    @empty
                        <div style="font-size: 13px; color: #a1a1aa;">No recent activity logged yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Live Site Health --}}
        <div class="bnm-health">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
                <strong>Live site health</strong>
                <span>&middot;</span>
                <span>Feeds active: <strong>{{ $activeSources }} of {{ $totalSources }}</strong></span>
                <span>&middot;</span>
                <span>AI Newsroom: <strong style="color: {{ $aiEnabled ? '#34d399' : '#fbbf24' }};">{{ $aiEnabled ? 'Enabled' : 'Paused' }}</strong></span>
                <span>&middot;</span>
                <span>Facebook Auto-Share: <strong>{{ $fbAutoShare ? 'Connected' : 'Off' }}</strong></span>
                <span>&middot;</span>
                <span>Web Push: <strong>{{ $onesignalEnabled ? 'Enabled' : 'Off' }}</strong></span>
                <span>&middot;</span>
                <span>Comments: <strong>{{ $commentsEnabled ? 'On (Moderated)' : 'Off' }}</strong></span>
            </div>
            <span style="color: #34d399; font-weight: 600;">AutoSchemaMigrator Ready</span>
        </div>
    </div>
</x-filament-panels::page>
