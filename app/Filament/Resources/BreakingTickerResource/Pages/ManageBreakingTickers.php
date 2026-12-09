<?php

namespace App\Filament\Resources\BreakingTickerResource\Pages;

use App\Filament\Resources\BreakingTickerResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageBreakingTickers extends ManageRecords
{
    protected static string $resource = BreakingTickerResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
