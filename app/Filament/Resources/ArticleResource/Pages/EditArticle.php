<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Pages\PhotocardStudio;
use App\Filament\Resources\ArticleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('photocard')
                ->label('Open Photocard Studio')
                ->icon('heroicon-o-photo')
                ->color('success')
                ->url(fn (): string => PhotocardStudio::getUrl(['article' => $this->record->id])),
            Actions\DeleteAction::make(),
        ];
    }
}
