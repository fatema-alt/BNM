<?php

namespace App\Filament\Resources\SocialPostResource\Pages;

use App\Filament\Resources\SocialPostResource;
use App\Models\AiNewsSetting;
use App\Models\SocialPost;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageSocialPosts extends ManageRecords
{
    protected static string $resource = SocialPostResource::class;

    public function getSubheading(): ?string
    {
        $published = SocialPost::where('status', 'published')->count();
        $pending = SocialPost::where('status', 'pending_approval')->count();
        $scheduled = SocialPost::whereIn('status', ['approved', 'scheduled'])->count();
        $failed = SocialPost::whereIn('status', ['failed', 'permanently_failed'])->count();
        $attempted = $published + $failed;
        $successRate = $attempted > 0 ? (int) round(($published / $attempted) * 100) : 100;

        return "Published: {$published} · Pending Approval: {$pending} · Scheduled: {$scheduled} · Failed: {$failed} · Success Rate: {$successRate}%";
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('templates_and_channels')
                ->label('Templates & Channels')
                ->icon('heroicon-o-cog-6-tooth')
                ->form([
                    Forms\Components\TextInput::make('telegram_channel_id')
                        ->label('Telegram Channel ID (e.g. @bnm_news)')
                        ->default(fn () => AiNewsSetting::getValue('telegram_channel_id', '')),
                    Forms\Components\TextInput::make('telegram_bot_token')
                        ->label('Telegram Bot Token (leave blank to keep current)')
                        ->password(),
                    Forms\Components\TextInput::make('whatsapp_phone_number_id')
                        ->label('WhatsApp Phone Number ID')
                        ->default(fn () => AiNewsSetting::getValue('whatsapp_phone_number_id', '')),
                    Forms\Components\TextInput::make('whatsapp_channel_to')
                        ->label('WhatsApp Target ID / Number')
                        ->default(fn () => AiNewsSetting::getValue('whatsapp_channel_to', '')),
                    Forms\Components\TextInput::make('whatsapp_access_token')
                        ->label('WhatsApp Access Token (leave blank to keep current)')
                        ->password(),
                    Forms\Components\Textarea::make('social_template_x')
                        ->label('X (Twitter) Template ({title}, {excerpt}, {url}, {category})')
                        ->rows(2)
                        ->default(fn () => AiNewsSetting::getValue('social_template_x', '{title} {url}')),
                    Forms\Components\Textarea::make('social_template_telegram')
                        ->label('Telegram Template')
                        ->rows(2)
                        ->default(fn () => AiNewsSetting::getValue('social_template_telegram', "{title}\n\n{url}")),
                ])
                ->action(function (array $data) {
                    AiNewsSetting::setValue('telegram_channel_id', trim((string) ($data['telegram_channel_id'] ?? '')) ?: null);
                    if (filled($data['telegram_bot_token'] ?? null)) {
                        AiNewsSetting::setEncrypted('telegram_bot_token', trim($data['telegram_bot_token']));
                    }
                    AiNewsSetting::setValue('whatsapp_phone_number_id', trim((string) ($data['whatsapp_phone_number_id'] ?? '')) ?: null);
                    AiNewsSetting::setValue('whatsapp_channel_to', trim((string) ($data['whatsapp_channel_to'] ?? '')) ?: null);
                    if (filled($data['whatsapp_access_token'] ?? null)) {
                        AiNewsSetting::setEncrypted('whatsapp_access_token', trim($data['whatsapp_access_token']));
                    }
                    AiNewsSetting::setValue('social_template_x', $data['social_template_x'] ?? null);
                    AiNewsSetting::setValue('social_template_telegram', $data['social_template_telegram'] ?? null);
                    Notification::make()->title('Social channel templates saved')->success()->send();
                }),
            Actions\CreateAction::make()->label('Schedule Social Post'),
        ];
    }
}
