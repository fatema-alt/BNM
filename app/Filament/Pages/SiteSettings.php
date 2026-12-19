<?php

namespace App\Filament\Pages;

use App\Support\SiteConfig;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SiteSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Site Settings';

    protected static ?string $title = 'Site Settings (Branding, Socials & Defaults)';

    protected static string $view = 'filament.pages.site-settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'super_admin';
    }

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'name_bn' => SiteConfig::get('name_bn', 'বাংলাদেশ নিউজ মিডিয়া'),
            'name_en' => SiteConfig::get('name_en', 'Bangladesh News Media'),
            'tagline_bn' => SiteConfig::get('tagline_bn', 'তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!'),
            'tagline_en' => SiteConfig::get('tagline_en', 'Information, Knowledge & Entertainment — On One Platform'),
            'default_locale' => SiteConfig::defaultLocale(),
            'contact_email' => SiteConfig::contactEmail(),
            'logo_light' => SiteConfig::get('logo_light'),
            'logo_dark' => SiteConfig::get('logo_dark'),
            'favicon_path' => SiteConfig::get('favicon_path'),
            'default_og_image' => SiteConfig::get('default_og_image'),
            'facebook_url' => SiteConfig::get('facebook_url', 'https://www.facebook.com/bangladeshnewsmediaofficial'),
            'youtube_url' => SiteConfig::get('youtube_url', 'https://www.youtube.com/@bangladeshnewsmedia'),
            'tiktok_url' => SiteConfig::get('tiktok_url', 'https://www.tiktok.com/@bangladeshnewsmed'),
            'instagram_url' => SiteConfig::get('instagram_url', 'https://www.instagram.com/bangladeshnewsmedia365'),
            'twitter_url' => SiteConfig::get('twitter_url', 'https://twitter.com/BDnewsmedia365'),
            'footer_text_bn' => SiteConfig::footerText('bn'),
            'footer_text_en' => SiteConfig::footerText('en'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make('Brand Identity & Language')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name_bn')->label('Site Name (Bangla)')->required(),
                        Forms\Components\TextInput::make('name_en')->label('Site Name (English)')->required(),
                        Forms\Components\TextInput::make('tagline_bn')->label('Tagline (Bangla)'),
                        Forms\Components\TextInput::make('tagline_en')->label('Tagline (English)'),
                        Forms\Components\Select::make('default_locale')
                            ->label('Default Language')
                            ->options(['bn' => 'বাংলা (Bangla)', 'en' => 'English'])
                            ->default('bn')
                            ->required(),
                        Forms\Components\TextInput::make('contact_email')->label('Contact Email')->email()->required(),
                    ]),

                Forms\Components\Section::make('Logos, Favicon & Default OG Image')
                    ->columns(2)
                    ->schema([
                        Forms\Components\FileUpload::make('logo_light')->label('Logo (Light Mode)')->image()->directory('branding'),
                        Forms\Components\FileUpload::make('logo_dark')->label('Logo (Dark Mode)')->image()->directory('branding'),
                        Forms\Components\FileUpload::make('favicon_path')->label('Favicon')->image()->directory('branding'),
                        Forms\Components\FileUpload::make('default_og_image')->label('Default OG Share Image')->image()->directory('branding'),
                    ]),

                Forms\Components\Section::make('Social Links')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('facebook_url')->label('Facebook URL')->url(),
                        Forms\Components\TextInput::make('youtube_url')->label('YouTube URL')->url(),
                        Forms\Components\TextInput::make('tiktok_url')->label('TikTok URL')->url(),
                        Forms\Components\TextInput::make('instagram_url')->label('Instagram URL')->url(),
                        Forms\Components\TextInput::make('twitter_url')->label('X / Twitter URL')->url(),
                    ]),

                Forms\Components\Section::make('Footer Text')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Textarea::make('footer_text_bn')->label('Footer Text (Bangla)')->rows(2),
                        Forms\Components\Textarea::make('footer_text_en')->label('Footer Text (English)')->rows(2),
                    ]),
            ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            SiteConfig::set($key, is_string($value) ? $value : null);
        }

        Notification::make()
            ->title('Site settings saved')
            ->success()
            ->send();
    }
}
