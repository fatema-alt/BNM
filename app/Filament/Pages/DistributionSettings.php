<?php

namespace App\Filament\Pages;

use App\Models\AiNewsSetting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class DistributionSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Push & Social';

    protected static ?string $title = 'OneSignal Web Push & Facebook Auto-Share';

    protected static string $view = 'filament.pages.distribution-settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'super_admin';
    }

    public bool $onesignalEnabled = false;

    public bool $onesignalBreakingOnly = true;

    public string $onesignalAppId = '';

    public string $onesignalRestApiKey = '';

    public bool $fbAutoShareEnabled = false;

    public string $fbPageId = '';

    public string $fbPageAccessToken = '';

    public function mount(): void
    {
        $this->onesignalEnabled = AiNewsSetting::getValue('onesignal_enabled', '0') === '1';
        $this->onesignalBreakingOnly = AiNewsSetting::getValue('onesignal_breaking_only', '1') === '1';
        $this->onesignalAppId = (string) (AiNewsSetting::getValue('onesignal_app_id', '') ?? '');
        $this->fbAutoShareEnabled = AiNewsSetting::getValue('fb_auto_share_enabled', '0') === '1';
        $this->fbPageId = (string) (AiNewsSetting::getValue('fb_page_id', '') ?? '');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        AiNewsSetting::setValue('onesignal_enabled', $this->onesignalEnabled ? '1' : '0');
        AiNewsSetting::setValue('onesignal_breaking_only', $this->onesignalBreakingOnly ? '1' : '0');
        AiNewsSetting::setValue('onesignal_app_id', trim($this->onesignalAppId) ?: null);

        if (filled($this->onesignalRestApiKey)) {
            AiNewsSetting::setEncrypted('onesignal_rest_api_key', trim($this->onesignalRestApiKey));
            $this->onesignalRestApiKey = '';
        }

        AiNewsSetting::setValue('fb_auto_share_enabled', $this->fbAutoShareEnabled ? '1' : '0');
        AiNewsSetting::setValue('fb_page_id', trim($this->fbPageId) ?: null);

        if (filled($this->fbPageAccessToken)) {
            AiNewsSetting::setEncrypted('fb_page_access_token', trim($this->fbPageAccessToken));
            $this->fbPageAccessToken = '';
        }

        Notification::make()
            ->title('Push & Facebook settings saved')
            ->success()
            ->send();
    }
}
