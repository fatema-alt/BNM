<?php

namespace App\Filament\Resources\MediaItemResource\Pages;

use App\Filament\Resources\MediaItemResource;
use App\Services\Media\MediaProcessorService;
use Filament\Resources\Pages\CreateRecord;

class CreateMediaItem extends CreateRecord
{
    protected static string $resource = MediaItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['uploaded_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        app(MediaProcessorService::class)->processMediaItem($this->record);
    }
}
