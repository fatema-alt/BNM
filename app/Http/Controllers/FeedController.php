<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class FeedController extends Controller
{
    public function sitemap(): Response
    {
        $categories = Category::where('is_active', true)->get();
        $articles = Article::with('category')->published()->latest('published_at')->limit(500)->get();

        $xml = view('feeds.sitemap', compact('categories', 'articles'))->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function newsSitemap(): Response
    {
        $articles = Article::with(['category', 'tags'])
            ->published()
            ->when(Schema::hasColumn('articles', 'include_news_schema'), fn ($q) => $q->where('include_news_schema', true))
            ->where('published_at', '>=', now()->subHours(48))
            ->latest('published_at')
            ->limit(1000)
            ->get();

        $xml = view('feeds.news-sitemap', compact('articles'))->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function rss(string $locale = 'bn'): Response
    {
        $articles = Article::with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->latest('published_at')
            ->limit(50)
            ->get();

        $xml = view('feeds.rss', compact('articles', 'locale'))->render();

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
