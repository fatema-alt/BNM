<?php

namespace App\Filament\Resources\AiNewsSourceResource\Pages;

use App\Filament\Resources\AiNewsSourceResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAiNewsSources extends ManageRecords
{
    protected static string $resource = AiNewsSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
