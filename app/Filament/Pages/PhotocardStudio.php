<?php

namespace App\Filament\Pages;

use App\Models\Article;
use App\Support\BanglaHelper;
use App\Support\PermissionMatrix;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class PhotocardStudio extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Photocard Studio';

    protected static ?string $title = 'BNM Facebook Photocard Studio';

    protected static string $view = 'filament.pages.photocard-studio';

    public static function canAccess(): bool
    {
        return PermissionMatrix::userCan('create_article')
            || PermissionMatrix::userCan('edit_own_article')
            || PermissionMatrix::userCan('edit_all_articles');
    }

    public ?int $selectedArticleId = null;

    public string $theme = 'bnm-green';

    public string $ratio = 'portrait'; // portrait (1080x1350) | landscape (1200x630)

    public string $kickerText = '';

    public string $headlineText = '';

    public string $dateText = '';

    public string $imageUrl = '/images/bnm-placeholder.svg';

    public string $shortCode = 'bnm';

    public function mount(): void
    {
        $requestedId = request()->integer('article');

        $article = $requestedId
            ? Article::with('category')->find($requestedId)
            : Article::with('category')->latest('published_at')->first();

        if ($article) {
            $this->loadArticle($article);
        }
    }

    public function updatedSelectedArticleId(?int $value): void
    {
        if (! $value) {
            return;
        }

        $article = Article::with('category')->find($value);
        if ($article) {
            $this->loadArticle($article);
        }
    }

    protected function loadArticle(Article $article): void
    {
        $this->selectedArticleId = $article->id;
        $this->kickerText = $article->kicker ?: ($article->category?->label($article->locale) ?? 'বাংলাদেশ');
        $this->headlineText = $article->title;
        $this->dateText = BanglaHelper::formatDateTime($article->published_at ?? now(), $article->locale);
        $this->imageUrl = $article->imageUrl();
        $this->shortCode = $article->short_code;
    }

    public function getArticlesListProperty(): Collection
    {
        return Article::query()
            ->orderByDesc('published_at')
            ->limit(60)
            ->get(['id', 'locale', 'title', 'short_code']);
    }
}
