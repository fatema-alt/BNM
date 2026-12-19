<?php

namespace App\Filament\Pages;

use App\Models\AiNewsSetting;
use App\Models\ArticleViewStat;
use App\Support\PermissionMatrix;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnalyticsDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Analytics';

    protected static ?string $title = 'Traffic & Audience Analytics';

    protected static string $view = 'filament.pages.analytics-dashboard';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public string $ga4MeasurementId = '';

    public string $plausibleDomain = '';

    public function mount(): void
    {
        $this->ga4MeasurementId = (string) (AiNewsSetting::getValue('ga4_measurement_id', '') ?? '');
        $this->plausibleDomain = (string) (AiNewsSetting::getValue('plausible_domain', '') ?? '');
    }

    public function saveTracking(): void
    {
        abort_unless(static::canAccess(), 403);
        AiNewsSetting::setValue('ga4_measurement_id', trim($this->ga4MeasurementId) ?: null);
        AiNewsSetting::setValue('plausible_domain', trim($this->plausibleDomain) ?: null);

        Notification::make()
            ->title('Google Analytics / Plausible settings saved')
            ->success()
            ->send();
    }

    protected function getViewData(): array
    {
        if (! Schema::hasTable('article_view_stats')) {
            return [
                'todayViews' => 0,
                'weekViews' => 0,
                'topArticles' => collect(),
                'topCategories' => collect(),
                'trafficSources' => collect(),
            ];
        }

        $today = now()->toDateString();
        $weekStart = now()->subDays(6)->toDateString();

        $todayViews = (int) ArticleViewStat::where('view_date', $today)->sum('views');
        $weekViews = (int) ArticleViewStat::where('view_date', '>=', $weekStart)->sum('views');

        $topArticles = ArticleViewStat::query()
            ->select('article_id', DB::raw('SUM(views) as total_views'))
            ->with('article:id,title,short_code,locale,category_id')
            ->where('view_date', '>=', $weekStart)
            ->groupBy('article_id')
            ->orderByDesc('total_views')
            ->limit(10)
            ->get();

        $topCategories = ArticleViewStat::query()
            ->select('category_id', DB::raw('SUM(views) as total_views'))
            ->with('category:id,name_bn,name_en')
            ->where('view_date', '>=', $weekStart)
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->orderByDesc('total_views')
            ->limit(8)
            ->get();

        $trafficSources = ArticleViewStat::query()
            ->select('source', DB::raw('SUM(views) as total_views'))
            ->where('view_date', '>=', $weekStart)
            ->groupBy('source')
            ->orderByDesc('total_views')
            ->limit(8)
            ->get();

        return compact('todayViews', 'weekViews', 'topArticles', 'topCategories', 'trafficSources');
    }
}
