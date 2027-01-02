<?php

namespace App\Filament\Pages;

use App\Jobs\ScanNewsSourceJob;
use App\Models\AiNewsApiUsage;
use App\Models\AiNewsExceptionQueue;
use App\Models\AiNewsGenerationLog;
use App\Models\AiNewsProcessingJob;
use App\Models\AiNewsSetting;
use App\Models\AiNewsSource;
use App\Models\AiNewsSourceArticle;
use App\Models\AiNewsSourceScan;
use App\Services\AiNewsroom\SourceMonitorService;
use App\Support\PermissionMatrix;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class AiNewsroomDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationGroup = 'AI Newsroom';

    protected static ?string $navigationLabel = 'AI Dashboard';

    protected static ?string $title = 'AI Newsroom — Autonomous Control Center';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.ai-newsroom-dashboard';

    public static function canAccess(): bool
    {
        return PermissionMatrix::userCan('manage_ai');
    }

    public string $dateRange = '7d';

    public ?int $sourceFilter = null;

    public string $languageFilter = 'all';

    public string $statusFilter = 'all';

    protected function getHeaderActions(): array
    {
        $enabled = AiNewsSetting::isEnabled();
        $sportsOnly = AiNewsSetting::isSportsOnly();

        return [
            Actions\Action::make('toggle_sports_only')
                ->label($sportsOnly ? 'Sports-Only Filter: ON' : 'Sports-Only Filter: OFF')
                ->icon('heroicon-o-trophy')
                ->color($sportsOnly ? 'success' : 'gray')
                ->action(function () use ($sportsOnly) {
                    abort_unless(PermissionMatrix::userCan('manage_ai'), 403);
                    AiNewsSetting::setSportsOnly(! $sportsOnly);

                    Notification::make()
                        ->title(! $sportsOnly ? 'Sports-Only Filter Turned ON' : 'Sports-Only Filter Turned OFF')
                        ->body(! $sportsOnly
                            ? 'Only sports news will be imported and published.'
                            : 'All news categories will be imported.')
                        ->success()
                        ->send();
                }),
            Actions\Action::make('toggle_ai_newsroom')
                ->label($enabled ? 'Turn OFF AI Newsroom' : 'Turn ON AI Newsroom')
                ->icon($enabled ? 'heroicon-o-pause-circle' : 'heroicon-o-play-circle')
                ->color($enabled ? 'danger' : 'success')
                ->requiresConfirmation()
                ->modalHeading($enabled ? 'Turn OFF Autonomous AI Newsroom?' : 'Turn ON Autonomous AI Newsroom?')
                ->modalDescription($enabled
                    ? 'This will pause all automatic source scanning, AI writing, and auto-publishing until you turn it back on.'
                    : 'This will resume automatic source scanning, AI writing, and auto-publishing.')
                ->action(function () use ($enabled) {
                    abort_unless(PermissionMatrix::userCan('manage_ai'), 403);
                    AiNewsSetting::setEnabled(! $enabled);

                    Notification::make()
                        ->title(! $enabled ? 'AI Newsroom Turned ON' : 'AI Newsroom Turned OFF (Paused)')
                        ->status(! $enabled ? 'success' : 'warning')
                        ->send();
                }),

            Actions\Action::make('scan_now')
                ->label('Scan Active Sources Now')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->visible($enabled)
                ->action(function () {
                    abort_unless(PermissionMatrix::userCan('manage_ai'), 403);
                    $sources = AiNewsSource::where('is_enabled', true)
                        ->where('publishing_mode', '!=', 'disabled')
                        ->get();

                    $count = 0;
                    foreach ($sources as $source) {
                        ScanNewsSourceJob::dispatch($source->id);
                        $count++;
                    }

                    Notification::make()
                        ->title("Queued {$count} active source(s) for scanning")
                        ->body('Articles will appear shortly as the queue worker processes them.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function getIsAiEnabledProperty(): bool
    {
        return AiNewsSetting::isEnabled();
    }

    public function getStatsProperty(): array
    {
        $since = match ($this->dateRange) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };

        $sourceArticles = AiNewsSourceArticle::query()
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->when($this->sourceFilter, fn ($q) => $q->where('source_id', $this->sourceFilter))
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter));

        $logs = AiNewsGenerationLog::query()
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->when($this->sourceFilter, fn ($q) => $q->where('source_id', $this->sourceFilter));

        $usage = AiNewsApiUsage::query()
            ->when($since, fn ($q) => $q->where('usage_date', '>=', $since->toDateString()));

        return [
            'total_sources' => AiNewsSource::count(),
            'active_sources' => AiNewsSource::where('is_enabled', true)->count(),
            'detected_today' => AiNewsSourceArticle::whereDate('created_at', today())->count(),
            'processed' => (clone $sourceArticles)->whereIn('status', ['published', 'review_hold', 'exception', 'metadata_only'])->count(),
            'published' => (clone $logs)->where('publishing_status', 'published')->count(),
            'awaiting_verification' => AiNewsExceptionQueue::where('status', 'open')->count(),
            'duplicates' => AiNewsSourceScan::when($since, fn ($q) => $q->where('created_at', '>=', $since))->sum('duplicates_skipped'),
            'failed_jobs' => AiNewsProcessingJob::where('status', 'failed')->when($since, fn ($q) => $q->where('created_at', '>=', $since))->count(),
            'tokens_used' => (int) (clone $usage)->sum('tokens_used'),
            'images_generated' => (int) (clone $usage)->sum('images_generated'),
            'estimated_cost_usd' => round((float) (clone $usage)->sum('estimated_cost_usd'), 4),
        ];
    }

    public function getRecentLogsProperty()
    {
        return AiNewsGenerationLog::with('source')
            ->when($this->sourceFilter, fn ($q) => $q->where('source_id', $this->sourceFilter))
            ->latest()
            ->limit(12)
            ->get();
    }

    public function getSourcesListProperty()
    {
        return AiNewsSource::orderBy('name')->get();
    }
}
