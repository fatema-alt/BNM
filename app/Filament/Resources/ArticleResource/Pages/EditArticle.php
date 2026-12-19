<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Pages\PhotocardStudio;
use App\Filament\Resources\ArticleResource;
use App\Support\PermissionMatrix;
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

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! PermissionMatrix::userCan('publish_article')) {
            abort_if(
                in_array($this->record->status, ['published', 'scheduled'], true),
                403,
                'Published or scheduled articles require editorial permission to modify.'
            );
            abort_if(in_array($data['status'] ?? 'draft', ['published', 'scheduled'], true), 403, 'You do not have permission to publish articles.');
            $data['is_featured'] = (bool) $this->record->is_featured;
            $data['published_at'] = $this->record->published_at;
        }

        if (! PermissionMatrix::userCan('manage_breaking')) {
            abort_if(
                array_key_exists('is_breaking', $data) && (bool) $data['is_breaking'] !== (bool) $this->record->is_breaking,
                403,
                'You do not have permission to modify breaking news status.'
            );
            $data['is_breaking'] = (bool) $this->record->is_breaking;
        }

        if (! PermissionMatrix::userCan('edit_all_articles')) {
            $data['author_id'] = $this->record->author_id;
        }

        return $data;
    }
}
