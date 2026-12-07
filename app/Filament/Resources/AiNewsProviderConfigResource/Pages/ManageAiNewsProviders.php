<?php

namespace App\Filament\Resources\AiNewsProviderConfigResource\Pages;

use App\Filament\Resources\AiNewsProviderConfigResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAiNewsProviders extends ManageRecords
{
    protected static string $resource = AiNewsProviderConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
