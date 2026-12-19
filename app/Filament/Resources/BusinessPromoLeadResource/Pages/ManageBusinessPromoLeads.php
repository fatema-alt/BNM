<?php

namespace App\Filament\Resources\BusinessPromoLeadResource\Pages;

use App\Filament\Resources\BusinessPromoLeadResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageBusinessPromoLeads extends ManageRecords
{
    protected static string $resource = BusinessPromoLeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
