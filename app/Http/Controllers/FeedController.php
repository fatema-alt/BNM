<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class FeedController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('portal:sitemap', 600, function (): string {
            $categories = Category::where('is_active', true)->get();
            $articles = Article::with('category')
                ->published()
                ->latest('published_at')
                ->limit(500)
                ->get(['id', 'short_code', 'locale', 'category_id', 'updated_at', 'published_at']);

            return view('feeds.sitemap', compact('categories', 'articles'))->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function newsSitemap(): Response
    {
        $xml = Cache::remember('portal:news_sitemap', 300, function (): string {
            $articles = Article::with(['category', 'tags'])
                ->published()
                ->when(Schema::hasColumn('articles', 'include_news_schema'), fn ($q) => $q->where('include_news_schema', true))
                ->where('published_at', '>=', now()->subHours(48))
                ->latest('published_at')
                ->limit(1000)
                ->get(['id', 'short_code', 'locale', 'category_id', 'title', 'published_at', 'created_at']);

            return view('feeds.news-sitemap', compact('articles'))->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function rss(string $locale = 'bn'): Response
    {
        $locale = $locale === 'en' ? 'en' : 'bn';

        $xml = Cache::remember("portal:rss:{$locale}", 300, function () use ($locale): string {
            $articles = Article::with(['category', 'author'])
                ->published()
                ->forLocale($locale)
                ->latest('published_at')
                ->limit(50)
                ->get(['id', 'short_code', 'locale', 'category_id', 'author_id', 'title', 'excerpt', 'published_at', 'created_at']);

            return view('feeds.rss', compact('articles', 'locale'))->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
