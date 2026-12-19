<?php

namespace App\Filament\Pages;

use App\Models\AiNewsSetting;
use App\Services\Portal\VideoMetadataFetcher;
use App\Support\PermissionMatrix;
use App\Support\PromoLandingConfig;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class PromoLandingSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Audience & Growth';

    protected static ?string $navigationLabel = 'Promo Page & Calendar';

    protected static ?string $title = 'Business Promo Landing Page & Booking Calendar';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.promo-landing-settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'super_admin'
            || PermissionMatrix::userCan('edit_all_articles');
    }

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $cal = PromoLandingConfig::calendar();
        $page = PromoLandingConfig::page();

        $this->form->fill([
            'calendar' => [
                'enabled' => (bool) ($cal['enabled'] ?? true),
                'active_days' => array_map('strval', $cal['active_days'] ?? [6, 0, 1, 2, 3, 4]),
                'time_slots' => array_values($cal['time_slots'] ?? ['09:00', '11:00', '13:00', '15:00', '17:00']),
                'booking_window_days' => (int) ($cal['booking_window_days'] ?? 30),
                'min_lead_days' => max(1, (int) ($cal['min_lead_days'] ?? 1)),
                'max_bookings_per_slot' => (int) ($cal['max_bookings_per_slot'] ?? 1),
                'blocked_dates' => array_values($cal['blocked_dates'] ?? []),
            ],
            'visibility' => [
                'show_hero' => (bool) ($page['show_hero'] ?? true),
                'show_package' => (bool) ($page['show_package'] ?? true),
                'show_showcase' => (bool) ($page['show_showcase'] ?? true),
                'show_steps' => (bool) ($page['show_steps'] ?? true),
                'show_faq' => (bool) ($page['show_faq'] ?? true),
            ],
            'showcase_reels' => array_values($page['showcase_reels'] ?? PromoLandingConfig::defaultPage()['showcase_reels']),
            'bn' => $page['bn'] ?? PromoLandingConfig::defaultPage()['bn'],
            'en' => $page['en'] ?? PromoLandingConfig::defaultPage()['en'],
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Tabs::make('PromoSettingsTabs')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Booking Calendar')
                            ->icon('heroicon-o-calendar')
                            ->schema([
                                Forms\Components\Toggle::make('calendar.enabled')
                                    ->label('Enable Date & Time Booking Calendar on Landing Page')
                                    ->default(true),
                                Forms\Components\CheckboxList::make('calendar.active_days')
                                    ->label('Active Booking Days (6 days a week, Friday off by default)')
                                    ->options([
                                        '6' => 'Saturday',
                                        '0' => 'Sunday',
                                        '1' => 'Monday',
                                        '2' => 'Tuesday',
                                        '3' => 'Wednesday',
                                        '4' => 'Thursday',
                                        '5' => 'Friday',
                                    ])
                                    ->columns(4)
                                    ->required(),
                                Forms\Components\TagsInput::make('calendar.time_slots')
                                    ->label('Available Time Slots (24h HH:MM, e.g. 09:00, 11:00, 13:00, 15:00, 17:00)')
                                    ->placeholder('Add time like 19:00 and press Enter')
                                    ->helperText('Once a slot reaches Max Bookings, it is automatically hidden from the next visitor.')
                                    ->required(),
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('calendar.booking_window_days')
                                        ->label('Booking Window (Days Ahead)')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(90)
                                        ->required(),
                                    Forms\Components\TextInput::make('calendar.min_lead_days')
                                        ->label('Minimum Lead Days (1 = Tomorrow, no same-day booking)')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(14)
                                        ->required(),
                                    Forms\Components\TextInput::make('calendar.max_bookings_per_slot')
                                        ->label('Max Bookings Per Slot')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(10)
                                        ->required(),
                                ]),
                                Forms\Components\TagsInput::make('calendar.blocked_dates')
                                    ->label('Blocked Dates / Holidays (YYYY-MM-DD)')
                                    ->placeholder('e.g. 2026-12-25'),
                            ]),

                        Forms\Components\Tabs\Tab::make('Showcase Reels')
                            ->icon('heroicon-o-film')
                            ->schema([
                                Forms\Components\Repeater::make('showcase_reels')
                                    ->label('Facebook Reels & Demo Videos')
                                    ->helperText('Add, reorder, or remove Facebook Reel / YouTube links shown in the dark Showcase section on /promote and /en/promote.')
                                    ->addActionLabel('Add Facebook Reel')
                                    ->reorderable()
                                    ->collapsible()
                                    ->columns(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('url')
                                            ->label('Facebook Reel / Video URL')
                                            ->placeholder('https://www.facebook.com/reel/1510115857884716')
                                            ->url()
                                            ->required()
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get) {
                                                if (blank($state)) {
                                                    return;
                                                }
                                                $meta = app(VideoMetadataFetcher::class)->fetch($state);
                                                if (filled($meta['thumbnail_url']) && blank($get('thumbnail_url'))) {
                                                    $set('thumbnail_url', $meta['thumbnail_url']);
                                                }
                                                if (filled($meta['title']) && blank($get('title_en'))) {
                                                    $set('title_en', $meta['title']);
                                                }
                                            })
                                            ->columnSpanFull(),
                                        Forms\Components\TextInput::make('title_bn')
                                            ->label('Title (Bangla)')
                                            ->placeholder('বিজনেস প্রমোশন ফিচার — পর্ব ১')
                                            ->required(),
                                        Forms\Components\TextInput::make('title_en')
                                            ->label('Title (English)')
                                            ->placeholder('Business Promotion Feature — Episode 1')
                                            ->required(),
                                        Forms\Components\TextInput::make('tag_bn')
                                            ->label('Tag Badge (Bangla)')
                                            ->placeholder('লোকাল বিজনেস স্পটলাইট'),
                                        Forms\Components\TextInput::make('tag_en')
                                            ->label('Tag Badge (English)')
                                            ->placeholder('LOCAL BUSINESS'),
                                        Forms\Components\TextInput::make('thumbnail_url')
                                            ->label('Custom Thumbnail URL (optional)')
                                            ->url()
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Section Visibility')
                            ->icon('heroicon-o-eye')
                            ->schema([
                                Forms\Components\Toggle::make('visibility.show_hero')->label('Show Hero Section'),
                                Forms\Components\Toggle::make('visibility.show_package')->label('Show Free Feature Package Card'),
                                Forms\Components\Toggle::make('visibility.show_showcase')->label('Show Showcase Reels Section'),
                                Forms\Components\Toggle::make('visibility.show_steps')->label('Show 3-Step Process Section'),
                                Forms\Components\Toggle::make('visibility.show_faq')->label('Show FAQ Cards'),
                            ]),

                        Forms\Components\Tabs\Tab::make('Bangla Content (bn)')
                            ->schema($this->localeFields('bn')),

                        Forms\Components\Tabs\Tab::make('English Content (en)')
                            ->schema($this->localeFields('en')),
                    ]),
            ]);
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    private function localeFields(string $loc): array
    {
        return [
            Forms\Components\Section::make('Hero & Stats')
                ->columns(2)
                ->collapsible()
                ->schema([
                    Forms\Components\TextInput::make("{$loc}.hero_badge")->label('Hero Badge')->required()->columnSpanFull(),
                    Forms\Components\Textarea::make("{$loc}.hero_title")->label('Hero Headline')->rows(2)->required()->columnSpanFull(),
                    Forms\Components\Textarea::make("{$loc}.hero_subtitle")->label('Hero Subtitle')->rows(3)->required()->columnSpanFull(),
                    Forms\Components\TextInput::make("{$loc}.hero_primary_cta")->label('Primary Button')->required(),
                    Forms\Components\TextInput::make("{$loc}.hero_secondary_cta")->label('Secondary Button')->required(),
                    Forms\Components\TextInput::make("{$loc}.stat_1_value")->label('Stat 1 Value'),
                    Forms\Components\TextInput::make("{$loc}.stat_1_label")->label('Stat 1 Label'),
                    Forms\Components\TextInput::make("{$loc}.stat_2_value")->label('Stat 2 Value'),
                    Forms\Components\TextInput::make("{$loc}.stat_2_label")->label('Stat 2 Label'),
                    Forms\Components\TextInput::make("{$loc}.stat_3_value")->label('Stat 3 Value'),
                    Forms\Components\TextInput::make("{$loc}.stat_3_label")->label('Stat 3 Label'),
                ]),

            Forms\Components\Section::make('Feature Package Card')
                ->columns(3)
                ->collapsible()
                ->schema([
                    Forms\Components\TextInput::make("{$loc}.package_eyebrow")->label('Eyebrow'),
                    Forms\Components\TextInput::make("{$loc}.package_title")->label('Title'),
                    Forms\Components\TextInput::make("{$loc}.package_badge")->label('Badge'),
                    Forms\Components\Repeater::make("{$loc}.package_items")
                        ->label('Package Bullet Points')
                        ->schema([
                            Forms\Components\TextInput::make('title')->required(),
                            Forms\Components\TextInput::make('desc')->required(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),

            Forms\Components\Section::make('Showcase & How It Works')
                ->columns(2)
                ->collapsible()
                ->schema([
                    Forms\Components\TextInput::make("{$loc}.showcase_eyebrow")->label('Showcase Eyebrow'),
                    Forms\Components\TextInput::make("{$loc}.showcase_title")->label('Showcase Title'),
                    Forms\Components\Textarea::make("{$loc}.showcase_subtitle")->label('Showcase Subtitle')->rows(2)->columnSpanFull(),
                    Forms\Components\TextInput::make("{$loc}.steps_eyebrow")->label('Steps Eyebrow'),
                    Forms\Components\TextInput::make("{$loc}.steps_title")->label('Steps Title'),
                    Forms\Components\Repeater::make("{$loc}.steps")
                        ->label('Process Steps')
                        ->schema([
                            Forms\Components\TextInput::make('title')->required(),
                            Forms\Components\Textarea::make('desc')->rows(2)->required(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),

            Forms\Components\Section::make('Registration Form, Calendar Labels & FAQs')
                ->columns(2)
                ->collapsible()
                ->schema([
                    Forms\Components\TextInput::make("{$loc}.form_eyebrow")->label('Form Eyebrow'),
                    Forms\Components\TextInput::make("{$loc}.form_title")->label('Form Title'),
                    Forms\Components\Textarea::make("{$loc}.form_subtitle")->label('Form Subtitle')->rows(2)->columnSpanFull(),
                    Forms\Components\TextInput::make("{$loc}.calendar_heading")->label('Calendar Heading'),
                    Forms\Components\TextInput::make("{$loc}.calendar_subheading")->label('Calendar Subheading'),
                    Forms\Components\TextInput::make("{$loc}.submit_button")->label('Submit Button Label')->columnSpanFull(),
                    Forms\Components\Repeater::make("{$loc}.faqs")
                        ->label('FAQs')
                        ->schema([
                            Forms\Components\TextInput::make('q')->label('Question')->required(),
                            Forms\Components\Textarea::make('a')->label('Answer')->rows(2)->required(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
        ];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $state = $this->form->getState();

        $calInput = $state['calendar'] ?? [];
        $cleanSlots = array_values(array_unique(array_filter(array_map('trim', $calInput['time_slots'] ?? []), fn (string $s) => preg_match('/^\d{2}:\d{2}$/', $s) === 1)));
        sort($cleanSlots);

        $cleanBlocked = array_values(array_unique(array_filter(array_map('trim', $calInput['blocked_dates'] ?? []), fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1)));

        $calendarData = [
            'enabled' => (bool) ($calInput['enabled'] ?? true),
            'active_days' => array_values(array_map('intval', $calInput['active_days'] ?? [6, 0, 1, 2, 3, 4])),
            'time_slots' => $cleanSlots ?: ['09:00', '11:00', '13:00', '15:00', '17:00'],
            'booking_window_days' => max(1, min(90, (int) ($calInput['booking_window_days'] ?? 30))),
            'min_lead_days' => max(0, min(14, (int) ($calInput['min_lead_days'] ?? 0))),
            'max_bookings_per_slot' => max(1, min(10, (int) ($calInput['max_bookings_per_slot'] ?? 1))),
            'blocked_dates' => $cleanBlocked,
        ];

        $visibility = $state['visibility'] ?? [];
        $pageData = [
            'show_hero' => (bool) ($visibility['show_hero'] ?? true),
            'show_package' => (bool) ($visibility['show_package'] ?? true),
            'show_showcase' => (bool) ($visibility['show_showcase'] ?? true),
            'show_steps' => (bool) ($visibility['show_steps'] ?? true),
            'show_faq' => (bool) ($visibility['show_faq'] ?? true),
            'showcase_reels' => array_values($state['showcase_reels'] ?? PromoLandingConfig::defaultPage()['showcase_reels']),
            'bn' => $state['bn'] ?? PromoLandingConfig::defaultPage()['bn'],
            'en' => $state['en'] ?? PromoLandingConfig::defaultPage()['en'],
        ];

        AiNewsSetting::setValue(PromoLandingConfig::CALENDAR_SETTING_KEY, json_encode($calendarData, JSON_UNESCAPED_UNICODE));
        AiNewsSetting::setValue(PromoLandingConfig::PAGE_SETTING_KEY, json_encode($pageData, JSON_UNESCAPED_UNICODE));

        Notification::make()
            ->title('Promo landing page & calendar settings saved')
            ->success()
            ->send();
    }
}
