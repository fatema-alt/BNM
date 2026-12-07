<?php

namespace App\Filament\Resources\AiNewsAutomationRuleResource\Pages;

use App\Filament\Resources\AiNewsAutomationRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAiNewsRules extends ManageRecords
{
    protected static string $resource = AiNewsAutomationRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
