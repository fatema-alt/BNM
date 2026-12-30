<x-filament-panels::page>
    <style>
        .bnm-ana { display: flex; flex-direction: column; gap: 20px; font-family: Inter, "Noto Sans Bengali", system-ui, sans-serif; }
        .bnm-ana-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .bnm-ana-3 { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; }
        @media (max-width: 900px) { .bnm-ana-2, .bnm-ana-3 { grid-template-columns: 1fr; } }
        .bnm-acard { background: #121214; border: 1px solid #26262b; border-radius: 12px; padding: 20px; color: #f4f4f5; }
        .bnm-arow { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 0; border-top: 1px solid #26262b; font-size: 13px; }
        .bnm-arow:first-child { border-top: none; }
        .bnm-ainput { width: 100%; background: #0a0a0b; border: 1px solid #33333a; border-radius: 8px; color: #f4f4f5; padding: 10px 12px; font-size: 14px; }
    </style>

    <div class="bnm-ana">
        <div class="bnm-ana-2">
            <div class="bnm-acard">
                <div style="font-size: 12px; text-transform: uppercase; color: #a1a1aa; font-weight: 600;">Today's Views</div>
                <div style="margin-top: 8px; font-size: 32px; font-weight: 700; color: #34d399;">{{ number_format($todayViews) }}</div>
            </div>
            <div class="bnm-acard">
                <div style="font-size: 12px; text-transform: uppercase; color: #a1a1aa; font-weight: 600;">Last 7 Days Views</div>
                <div style="margin-top: 8px; font-size: 32px; font-weight: 700; color: #60a5fa;">{{ number_format($weekViews) }}</div>
            </div>
        </div>

        <div class="bnm-ana-3">
            <div class="bnm-acard">
                <h3 style="margin: 0 0 12px; font-size: 15px; font-weight: 600;">Top Articles (7 Days)</h3>
                <div>
                    @forelse($topArticles as $row)
                        <div class="bnm-arow">
                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $row->article?->title ?? 'Deleted Article' }}</span>
                            <strong style="flex-shrink: 0;">{{ number_format($row->total_views) }}</strong>
                        </div>
                    @empty
                        <p style="color: #a1a1aa; font-size: 13px;">No view data recorded yet.</p>
                    @endforelse
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div class="bnm-acard">
                    <h3 style="margin: 0 0 12px; font-size: 15px; font-weight: 600;">Top Categories (7 Days)</h3>
                    <div>
                        @forelse($topCategories as $row)
                            <div class="bnm-arow">
                                <span>{{ $row->category?->name_bn ?? 'Unknown' }}</span>
                                <strong>{{ number_format($row->total_views) }}</strong>
                            </div>
                        @empty
                            <p style="color: #a1a1aa; font-size: 13px;">No data yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bnm-acard">
                    <h3 style="margin: 0 0 12px; font-size: 15px; font-weight: 600;">Traffic Sources (7 Days)</h3>
                    <div>
                        @forelse($trafficSources as $row)
                            <div class="bnm-arow">
                                <span style="text-transform: capitalize;">{{ $row->source }}</span>
                                <strong>{{ number_format($row->total_views) }}</strong>
                            </div>
                        @empty
                            <p style="color: #a1a1aa; font-size: 13px;">No data yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <form wire:submit="saveTracking" class="bnm-acard">
            <h3 style="margin: 0 0 14px; font-size: 15px; font-weight: 600;">Google Analytics 4 &amp; Plausible Connection</h3>
            <div class="bnm-ana-2">
                <div>
                    <label style="display: block; margin-bottom: 6px; font-size: 12px; color: #a1a1aa;">GA4 Measurement ID (e.g. G-XXXXXXXXXX)</label>
                    <input type="text" wire:model="ga4MeasurementId" class="bnm-ainput" placeholder="G-XXXXXXXXXX">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 6px; font-size: 12px; color: #a1a1aa;">Plausible Domain (e.g. bangladeshnewsmedia.net)</label>
                    <input type="text" wire:model="plausibleDomain" class="bnm-ainput" placeholder="bangladeshnewsmedia.net">
                </div>
            </div>
            <div style="margin-top: 14px;">
                <x-filament::button type="submit">Save Analytics Settings</x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
