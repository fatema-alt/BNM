<?php

namespace App\Filament\Resources\AiNewsSourceResource\Pages;

use App\Filament\Resources\AiNewsSourceResource;
use App\Services\AiNewsroom\FreeNewsPresetService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageAiNewsSources extends ManageRecords
{
    protected static string $resource = AiNewsSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('load_free_presets')
                ->label('Load Free Bangla & English Feeds')
                ->icon('heroicon-o-sparkles')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('Adds free Bangla & English RSS feeds (active immediately) and NewsData.io / GNews.io API templates (enable after adding your free API key).')
                ->action(function (FreeNewsPresetService $presets) {
                    $result = $presets->installPresets();

                    Notification::make()
                        ->title('Free News Presets Loaded')
                        ->body("{$result['created']} new source(s) added, {$result['existing']} already existed.")
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
