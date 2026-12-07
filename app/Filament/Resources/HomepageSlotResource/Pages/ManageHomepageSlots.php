<?php

namespace App\Filament\Resources\HomepageSlotResource\Pages;

use App\Filament\Resources\HomepageSlotResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageHomepageSlots extends ManageRecords
{
    protected static string $resource = HomepageSlotResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
