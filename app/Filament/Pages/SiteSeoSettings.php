<?php

namespace App\Filament\Pages;

use App\Models\AiNewsSetting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SiteSeoSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'SEO & AdSense';

    protected static ?string $title = 'Google Search Console, News & AdSense Settings';

    protected static string $view = 'filament.pages.site-seo-settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'super_admin';
    }

    public string $googleSiteVerification = '';

    public string $adsenseClientId = '';

    public string $adsTxtContent = '';

    public string $metaPixelId = '';

    public function mount(): void
    {
        $this->googleSiteVerification = (string) (AiNewsSetting::getValue('google_site_verification', '') ?? '');
        $this->adsenseClientId = (string) (AiNewsSetting::getValue('adsense_client_id', '') ?? '');
        $this->adsTxtContent = (string) (AiNewsSetting::getValue('ads_txt_content', '') ?? '');
        $this->metaPixelId = (string) (AiNewsSetting::getValue('meta_pixel_id', '') ?? '');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        AiNewsSetting::setValue('google_site_verification', trim($this->googleSiteVerification) ?: null);
        AiNewsSetting::setValue('adsense_client_id', trim($this->adsenseClientId) ?: null);
        AiNewsSetting::setValue('ads_txt_content', trim($this->adsTxtContent) ?: null);
        AiNewsSetting::setValue('meta_pixel_id', trim($this->metaPixelId) ?: null);

        Notification::make()
            ->title('SEO & AdSense settings saved')
            ->success()
            ->send();
    }
}
