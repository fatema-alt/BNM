<?php

namespace App\Filament\Resources\RedirectRuleResource\Pages;

use App\Filament\Resources\RedirectRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageRedirectRules extends ManageRecords
{
    protected static string $resource = RedirectRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Add Redirect')];
    }
}
