<?php

namespace App\Filament\Resources\VideoReelResource\Pages;

use App\Filament\Resources\VideoReelResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageVideoReels extends ManageRecords
{
    protected static string $resource = VideoReelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Add Video / Reel'),
        ];
    }
}
