<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Resources\ArticleResource;
use App\Models\Article;
use App\Models\Category;
use App\Services\AiNewsroom\SportsNewsFilter;
use App\Services\Portal\PortalCacheService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('remove_non_sports_articles')
                ->label('Remove Non-Sports News')
                ->icon('heroicon-o-funnel')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Permanently deletes all articles that are not sports news, keeping only sports articles.')
                ->action(function (SportsNewsFilter $sportsFilter) {
                    $sportsCategoryId = Category::where('slug', 'sports')->value('id');
                    $deleted = 0;

                    Article::withTrashed()->chunkById(100, function ($articles) use ($sportsFilter, $sportsCategoryId, &$deleted) {
                        foreach ($articles as $article) {
                            $isSportsCat = $sportsCategoryId && (int) $article->category_id === (int) $sportsCategoryId;
                            $isSportsContent = $sportsFilter->isSports([
                                'original_headline' => (string) $article->title,
                                'permitted_excerpt' => (string) $article->excerpt,
                                'source_url' => (string) $article->source_url,
                                'canonical_url' => (string) $article->canonical_url,
                                'metadata' => [],
                            ]);

                            if (! $isSportsCat && ! $isSportsContent) {
                                $article->forceDelete();
                                $deleted++;
                            }
                        }
                    });

                    PortalCacheService::invalidateArticleCaches();
                    PortalCacheService::invalidateHomepageCaches();

                    Notification::make()
                        ->title("Removed {$deleted} non-sports article(s)")
                        ->success()
                        ->send();
                }),
            Actions\Action::make('remove_svg_articles')
                ->label('Remove Static / SVG News')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Permanently deletes all articles that use static/SVG placeholder images or broken image URLs, keeping only real-photo news.')
                ->action(function () {
                    $deleted = Article::withTrashed()
                        ->where(function ($query) {
                            $query->whereNull('featured_image')
                                ->orWhere('featured_image', '')
                                ->orWhere('featured_image', 'like', '%.svg%')
                                ->orWhere('featured_image', 'like', '%https//%')
                                ->orWhere('featured_image', 'like', '%http//%');
                        })
                        ->forceDelete();

                    PortalCacheService::invalidateArticleCaches();
                    PortalCacheService::invalidateHomepageCaches();

                    Notification::make()
                        ->title("Removed {$deleted} static / SVG article(s)")
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
