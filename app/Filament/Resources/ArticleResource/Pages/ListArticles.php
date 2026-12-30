<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Resources\ArticleResource;
use App\Models\Article;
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
