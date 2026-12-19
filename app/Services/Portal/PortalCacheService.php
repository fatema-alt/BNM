<?php

namespace App\Services\Portal;

use App\Models\Article;
use Illuminate\Support\Facades\Cache;

class PortalCacheService
{
    public static function articleVersion(): int
    {
        return (int) Cache::get('portal:ver:articles', 1);
    }

    public static function categoryVersion(): int
    {
        return (int) Cache::get('portal:ver:categories', 1);
    }

    public static function invalidateArticleCaches(?Article $article = null): void
    {
        Cache::increment('portal:ver:articles');
        Cache::forget('portal:home:bn');
        Cache::forget('portal:home:en');
        Cache::forget('portal:rss:bn');
        Cache::forget('portal:rss:en');
        Cache::forget('portal:sitemap');
        Cache::forget('portal:news_sitemap');

        if ($article && filled($article->short_code)) {
            Cache::forget("portal:article:{$article->short_code}");
        }
    }

    public static function invalidateTaxonomyCaches(): void
    {
        Cache::increment('portal:ver:categories');
        Cache::forget('portal:nav_categories');
        Cache::forget('portal:all_categories');
        Cache::forget('portal:home:bn');
        Cache::forget('portal:home:en');
        Cache::forget('portal:sitemap');
    }

    public static function invalidateHomepageCaches(): void
    {
        Cache::forget('portal:home:bn');
        Cache::forget('portal:home:en');
    }
}
