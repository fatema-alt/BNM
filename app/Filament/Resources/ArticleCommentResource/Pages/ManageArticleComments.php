<?php

namespace App\Filament\Resources\ArticleCommentResource\Pages;

use App\Filament\Resources\ArticleCommentResource;
use App\Models\AiNewsSetting;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageArticleComments extends ManageRecords
{
    protected static string $resource = ArticleCommentResource::class;

    protected function getHeaderActions(): array
    {
        $enabled = AiNewsSetting::getValue('comments_enabled', '0') === '1';

        return [
            Actions\Action::make('toggle_comments')
                ->label($enabled ? 'Turn Comments OFF' : 'Turn Comments ON')
                ->icon($enabled ? 'heroicon-o-no-symbol' : 'heroicon-o-chat-bubble-left-ellipsis')
                ->color($enabled ? 'danger' : 'success')
                ->action(function () use ($enabled) {
                    AiNewsSetting::setValue('comments_enabled', $enabled ? '0' : '1');
                    Notification::make()
                        ->title(! $enabled ? 'Reader comments enabled (moderated)' : 'Reader comments turned OFF sitewide')
                        ->status(! $enabled ? 'success' : 'warning')
                        ->send();
                }),
        ];
    }
}
