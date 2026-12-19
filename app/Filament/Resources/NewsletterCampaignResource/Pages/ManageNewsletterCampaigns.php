<?php

namespace App\Filament\Resources\NewsletterCampaignResource\Pages;

use App\Filament\Resources\NewsletterCampaignResource;
use App\Services\Portal\NewsletterCampaignGeneratorService;
use App\Support\PermissionMatrix;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageNewsletterCampaigns extends ManageRecords
{
    protected static string $resource = NewsletterCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate_ai_campaign')
                ->label('Generate AI Draft')
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->form([
                    Forms\Components\Select::make('locale')->options(['bn' => 'Bangla', 'en' => 'English'])->default('bn')->required(),
                    Forms\Components\Select::make('type')->options([
                        'daily_digest' => 'Daily Digest',
                        'weekly_digest' => 'Weekly Digest',
                        'breaking_alert' => 'Breaking News Alert',
                    ])->default('daily_digest')->required(),
                ])
                ->action(function (array $data) {
                    abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                    app(NewsletterCampaignGeneratorService::class)->generateDraftCampaign(
                        $data['locale'],
                        $data['type'],
                        auth()->id(),
                    );
                    Notification::make()->title('AI campaign draft created (pending approval)')->success()->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
