<?php

namespace App\Filament\Resources\NewsletterSubscriberResource\Pages;

use App\Filament\Resources\NewsletterSubscriberResource;
use App\Models\AiNewsSetting;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Services\Portal\NewsletterDigestService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageNewsletterSubscribers extends ManageRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    public function getSubheading(): ?string
    {
        $total = NewsletterSubscriber::count();
        $active = NewsletterSubscriber::where('status', 'active')->count();
        $pending = NewsletterSubscriber::where('status', 'pending')->count();
        $unsub = NewsletterSubscriber::where('status', 'unsubscribed')->count();
        $bounced = NewsletterSubscriber::whereIn('status', ['bounced', 'suppressed'])->count();
        $campaignsSent = NewsletterCampaign::where('status', 'sent')->count();

        return "Total: {$total} · Active: {$active} · Pending: {$pending} · Unsubscribed: {$unsub} · Bounced/Suppressed: {$bounced} · Campaigns Sent: {$campaignsSent}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('send_digest')
                ->label('Send Daily Digest')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->action(function () {
                    $result = app(NewsletterDigestService::class)->sendDailyDigest('bn');
                    Notification::make()
                        ->title("Digest processed ({$result['provider']}): {$result['sent']} subscriber(s)")
                        ->success()
                        ->send();
                }),
            Actions\Action::make('provider_settings')
                ->label('Brevo / Mailchimp Setup')
                ->icon('heroicon-o-cog-6-tooth')
                ->form([
                    Forms\Components\Select::make('newsletter_provider')
                        ->label('Digest Provider')
                        ->options([
                            'log' => 'Built-in Log / Preview',
                            'brevo' => 'Brevo (Sendinblue)',
                            'mailchimp' => 'Mailchimp',
                        ])
                        ->default(fn () => AiNewsSetting::getValue('newsletter_provider', 'log')),
                    Forms\Components\TextInput::make('brevo_api_key')
                        ->label('Brevo API Key (leave blank to keep current)')
                        ->password(),
                    Forms\Components\TextInput::make('mailchimp_api_key')
                        ->label('Mailchimp API Key (leave blank to keep current)')
                        ->password(),
                    Forms\Components\TextInput::make('mailchimp_list_id')
                        ->label('Mailchimp Audience / List ID')
                        ->default(fn () => AiNewsSetting::getValue('mailchimp_list_id', '')),
                ])
                ->action(function (array $data) {
                    AiNewsSetting::setValue('newsletter_provider', $data['newsletter_provider'] ?? 'log');
                    if (filled($data['brevo_api_key'] ?? null)) {
                        AiNewsSetting::setEncrypted('brevo_api_key', trim($data['brevo_api_key']));
                    }
                    if (filled($data['mailchimp_api_key'] ?? null)) {
                        AiNewsSetting::setEncrypted('mailchimp_api_key', trim($data['mailchimp_api_key']));
                    }
                    AiNewsSetting::setValue('mailchimp_list_id', trim((string) ($data['mailchimp_list_id'] ?? '')) ?: null);
                    Notification::make()->title('Newsletter provider settings saved')->success()->send();
                }),
            Actions\CreateAction::make()->label('Add Subscriber'),
        ];
    }
}
