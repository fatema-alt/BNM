<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Resources\ArticleResource;
use App\Support\PermissionMatrix;
use Filament\Resources\Pages\CreateRecord;

class CreateArticle extends CreateRecord
{
    protected static string $resource = ArticleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! PermissionMatrix::userCan('publish_article')) {
            abort_if(in_array($data['status'] ?? 'draft', ['published', 'scheduled'], true), 403, 'You do not have permission to publish articles.');
            $data['is_featured'] = false;
            $data['published_at'] = null;
        }

        if (! PermissionMatrix::userCan('manage_breaking')) {
            abort_if(! empty($data['is_breaking']), 403, 'You do not have permission to activate breaking news.');
            $data['is_breaking'] = false;
        }

        if (! PermissionMatrix::userCan('edit_all_articles')) {
            $data['author_id'] = auth()->id();
        }

        return $data;
    }
}
