<?php

namespace App\Filament\Pages;

use App\Jobs\ScanNewsSourceJob;
use App\Models\AdPlacement;
use App\Models\AiNewsApiUsage;
use App\Models\AiNewsAuditLog;
use App\Models\AiNewsExceptionQueue;
use App\Models\AiNewsGenerationLog;
use App\Models\AiNewsSetting;
use App\Models\AiNewsSource;
use App\Models\Article;
use App\Models\ArticleComment;
use App\Models\ArticleViewStat;
use App\Models\HomepageSlot;
use App\Models\LiveBlog;
use App\Models\NewsletterSubscriber;
use App\Models\NotFoundLog;
use App\Models\Poll;
use App\Models\RedirectRule;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Dashboard extends BaseDashboard
{
    protected static string $view = 'filament.pages.dashboard';

    public function scanSourcesNow(): void
    {
        abort_unless(\App\Support\PermissionMatrix::userCan('manage_ai'), 403);

        $sources = AiNewsSource::where('is_enabled', true)->get();
        foreach ($sources as $source) {
            ScanNewsSourceJob::dispatch($source->id);
        }

        Notification::make()
            ->title("Queued scan for {$sources->count()} active news source(s)")
            ->success()
            ->send();
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $hour = (int) now()->format('H');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $weekStart = now()->subDays(6)->toDateString();

        $publishedTodayQuery = Article::where('status', 'published')->whereDate('published_at', $today);
        $publishedToday = (clone $publishedTodayQuery)->count();
        $aiPublishedToday = (clone $publishedTodayQuery)->where('is_ai_generated', true)->count();
        $reporterPublishedToday = max(0, $publishedToday - $aiPublishedToday);
        $draftsCount = Article::where('status', 'draft')->count();

        $viewsToday = Schema::hasTable('article_view_stats')
            ? (int) ArticleViewStat::where('view_date', $today)->sum('views')
            : 0;
        $viewsYesterday = Schema::hasTable('article_view_stats')
            ? (int) ArticleViewStat::where('view_date', $yesterday)->sum('views')
            : 0;
        $views7d = Schema::hasTable('article_view_stats')
            ? (int) ArticleViewStat::where('view_date', '>=', $weekStart)->sum('views')
            : (int) Article::sum('views_count');

        $viewsDeltaPct = $viewsYesterday > 0
            ? (int) round((($viewsToday - $viewsYesterday) / $viewsYesterday) * 100)
            : ($viewsToday > 0 ? 100 : 0);

        $openExceptions = Schema::hasTable('ai_news_exception_queue')
            ? AiNewsExceptionQueue::where('status', 'open')->count()
            : 0;
        $oldestException = Schema::hasTable('ai_news_exception_queue')
            ? AiNewsExceptionQueue::where('status', 'open')->oldest('created_at')->first()
            : null;

        $monthlyBudget = (float) (AiNewsSetting::getValue('ai_monthly_budget_usd', '50') ?: 50);
        $monthlySpend = Schema::hasTable('ai_news_api_usage') && Schema::hasColumn('ai_news_api_usage', 'estimated_cost_usd')
            ? (float) AiNewsApiUsage::whereYear('usage_date', now()->year)
                ->whereMonth('usage_date', now()->month)
                ->sum('estimated_cost_usd')
            : 0.0;
        $budgetPct = $monthlyBudget > 0 ? min(100, (int) round(($monthlySpend / $monthlyBudget) * 100)) : 0;

        // Needs Attention items (live database checks)
        $attentionItems = [];
        if ($openExceptions > 0) {
            $attentionItems[] = [
                'text' => "{$openExceptions} story exception(s) awaiting editorial verification",
                'badge' => 'Review',
                'tone' => 'amber',
                'url' => url('/admin/ai-news-exception-queue'),
            ];
        }

        $failedAiToday = Schema::hasTable('ai_news_generation_logs')
            ? AiNewsGenerationLog::whereNotNull('error_message')->whereDate('created_at', $today)->count()
            : 0;
        if ($failedAiToday > 0) {
            $attentionItems[] = [
                'text' => "{$failedAiToday} AI generation job(s) failed today",
                'badge' => 'Logs',
                'tone' => 'red',
                'url' => url('/admin/ai-news-generation-logs'),
            ];
        }

        $failingSources = Schema::hasTable('ai_news_sources')
            ? AiNewsSource::where('is_enabled', true)->whereNotNull('last_error')->count()
            : 0;
        if ($failingSources > 0) {
            $attentionItems[] = [
                'text' => "{$failingSources} active news source(s) reported scan errors",
                'badge' => 'Check',
                'tone' => 'red',
                'url' => url('/admin/ai-news-sources'),
            ];
        }

        $pendingComments = Schema::hasTable('article_comments')
            ? ArticleComment::where('status', 'pending')->count()
            : 0;
        if ($pendingComments > 0) {
            $attentionItems[] = [
                'text' => "{$pendingComments} reader comment(s) awaiting moderation",
                'badge' => 'Moderate',
                'tone' => 'amber',
                'url' => url('/admin/article-comments'),
            ];
        }

        $expiringAds = Schema::hasTable('ad_placements')
            ? AdPlacement::where('is_active', true)->whereNotNull('ends_at')->whereBetween('ends_at', [now(), now()->addDays(2)])->count()
            : 0;
        if ($expiringAds > 0) {
            $attentionItems[] = [
                'text' => "{$expiringAds} ad placement(s) expire within 48 hours",
                'badge' => 'Renew',
                'tone' => 'amber',
                'url' => url('/admin/ad-placements'),
            ];
        }

        $expiringSlots = Schema::hasTable('homepage_slots')
            ? HomepageSlot::whereNotNull('expires_at')->whereBetween('expires_at', [now(), now()->addDay()])->count()
            : 0;
        if ($expiringSlots > 0) {
            $attentionItems[] = [
                'text' => "{$expiringSlots} homepage slot(s) expire within 24 hours",
                'badge' => 'Replace',
                'tone' => 'amber',
                'url' => url('/admin/homepage-slots'),
            ];
        }

        $notFoundCount = Schema::hasTable('not_found_logs') ? NotFoundLog::count() : 0;
        if ($notFoundCount > 0) {
            $attentionItems[] = [
                'text' => "{$notFoundCount} 404 URL(s) logged — consider adding 301 redirects",
                'badge' => 'Fix',
                'tone' => 'amber',
                'url' => url('/admin/not-found-logs'),
            ];
        }

        // Top Articles Today (from article_view_stats, fallback to overall published views_count)
        $topArticles = collect();
        if (Schema::hasTable('article_view_stats')) {
            $topArticles = ArticleViewStat::query()
                ->select('article_id', DB::raw('SUM(views) as period_views'))
                ->with('article.category')
                ->where('view_date', $today)
                ->groupBy('article_id')
                ->orderByDesc('period_views')
                ->limit(5)
                ->get()
                ->filter(fn ($row) => $row->article !== null)
                ->map(fn ($row) => [
                    'title' => $row->article->title,
                    'category' => $row->article->category?->name_bn ?? 'News',
                    'views' => (int) $row->period_views,
                    'url' => url('/admin/articles/' . $row->article->id . '/edit'),
                ]);
        }

        if ($topArticles->isEmpty()) {
            $topArticles = Article::with('category')
                ->where('status', 'published')
                ->orderByDesc('views_count')
                ->limit(5)
                ->get()
                ->map(fn (Article $a) => [
                    'title' => $a->title,
                    'category' => $a->category?->name_bn ?? 'News',
                    'views' => (int) $a->views_count,
                    'url' => url('/admin/articles/' . $a->id . '/edit'),
                ]);
        }

        $trafficSources = Schema::hasTable('article_view_stats')
            ? ArticleViewStat::query()
                ->select('source', DB::raw('SUM(views) as total_views'))
                ->where('view_date', '>=', $weekStart)
                ->groupBy('source')
                ->orderByDesc('total_views')
                ->limit(4)
                ->get()
            : collect();

        $recentAudit = Schema::hasTable('ai_news_audit_logs')
            ? AiNewsAuditLog::with('user:id,name')->latest('created_at')->limit(5)->get()
            : collect();

        $totalSources = Schema::hasTable('ai_news_sources') ? AiNewsSource::count() : 0;
        $activeSources = Schema::hasTable('ai_news_sources') ? AiNewsSource::where('is_enabled', true)->count() : 0;
        $subscribersCount = Schema::hasTable('newsletter_subscribers') ? NewsletterSubscriber::where('status', 'active')->count() : 0;
        $activePollsCount = Schema::hasTable('polls') ? Poll::active()->count() : 0;
        $liveBlogsCount = Schema::hasTable('live_blogs') ? LiveBlog::where('is_live', true)->count() : 0;
        $redirectsCount = Schema::hasTable('redirects') ? RedirectRule::where('is_active', true)->count() : 0;

        return [
            'user' => $user,
            'greeting' => $greeting,
            'publishedToday' => $publishedToday,
            'aiPublishedToday' => $aiPublishedToday,
            'reporterPublishedToday' => $reporterPublishedToday,
            'draftsCount' => $draftsCount,
            'viewsToday' => $viewsToday,
            'views7d' => $views7d,
            'viewsDeltaPct' => $viewsDeltaPct,
            'openExceptions' => $openExceptions,
            'oldestException' => $oldestException,
            'monthlySpend' => $monthlySpend,
            'monthlyBudget' => $monthlyBudget,
            'budgetPct' => $budgetPct,
            'attentionItems' => $attentionItems,
            'topArticles' => $topArticles,
            'trafficSources' => $trafficSources,
            'recentAudit' => $recentAudit,
            'totalSources' => $totalSources,
            'activeSources' => $activeSources,
            'subscribersCount' => $subscribersCount,
            'activePollsCount' => $activePollsCount,
            'liveBlogsCount' => $liveBlogsCount,
            'redirectsCount' => $redirectsCount,
            'aiEnabled' => AiNewsSetting::isEnabled(),
            'fbAutoShare' => AiNewsSetting::getValue('fb_auto_share_enabled', '0') === '1',
            'onesignalEnabled' => AiNewsSetting::getValue('onesignal_enabled', '0') === '1',
            'commentsEnabled' => AiNewsSetting::getValue('comments_enabled', '0') === '1',
        ];
    }
}
