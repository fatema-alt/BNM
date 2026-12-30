<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AiNewsSourceResource\Pages;
use App\Models\AiNewsSource;
use App\Models\Category;
use App\Rules\SafeExternalUrl;
use App\Services\AiNewsroom\SourceMonitorService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AiNewsSourceResource extends Resource
{
    protected static ?string $model = AiNewsSource::class;

    protected static ?string $navigationIcon = 'heroicon-o-rss';

    protected static ?string $navigationGroup = 'AI Newsroom';

    protected static ?string $navigationLabel = 'News Sources';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return \App\Support\PermissionMatrix::userCan('manage_ai');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Source Identity & Feed')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->required()->maxLength(150),
                    Forms\Components\Select::make('source_type')
                        ->options([
                            'rss' => 'RSS Feed',
                            'atom' => 'Atom Feed',
                            'news_api' => 'Licensed News API',
                            'authorized_feed' => 'Authorized Website Feed',
                            'structured_feed' => 'Structured JSON Feed',
                        ])
                        ->default('rss')
                        ->required(),
                    Forms\Components\TextInput::make('website_url')->url()->required()->rules([new SafeExternalUrl()]),
                    Forms\Components\TextInput::make('feed_url')->url()->rules([new SafeExternalUrl()]),
                    Forms\Components\TextInput::make('api_endpoint')->url()->rules([new SafeExternalUrl()]),
                    Forms\Components\TextInput::make('api_key')
                        ->password()
                        ->formatStateUsing(fn () => null)
                        ->placeholder('Leave blank to keep existing key')
                        ->dehydrated(fn ($state) => filled($state)),
                ]),

            Forms\Components\Section::make('Content Rights & Verification')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('permission_status')
                        ->options([
                            'authorized' => 'Authorized (Full AI Rewrite)',
                            'licensed' => 'Licensed API / Agreement',
                            'creative_commons' => 'Creative Commons',
                            'public_domain' => 'Public Domain',
                            'metadata_only' => 'Metadata & Link Only',
                            'unknown' => 'Unknown (Hold in Queue)',
                            'restricted' => 'Restricted (Do Not Rewrite)',
                        ])
                        ->default('unknown')
                        ->required(),
                    Forms\Components\TextInput::make('attribution_url')->url(),
                    Forms\Components\TextInput::make('reliability_rating')->numeric()->minValue(1)->maxValue(10)->default(7),
                ]),

            Forms\Components\Section::make('Language, Category & Automation')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('language')->options(['bn' => 'Bangla', 'en' => 'English'])->default('bn'),
                    Forms\Components\Select::make('target_language')->options(['bn' => 'বাংলা (Bangla)', 'en' => 'English'])->default('bn'),
                    Forms\Components\TextInput::make('country')->default('BD')->maxLength(10),
                    Forms\Components\Select::make('default_category_id')
                        ->label('Default Category')
                        ->options(fn () => Category::whereNull('parent_id')->pluck('name_bn', 'id'))
                        ->searchable(),
                    Forms\Components\Select::make('default_subcategory_id')
                        ->label('Default Subcategory')
                        ->options(fn () => Category::whereNotNull('parent_id')->pluck('name_bn', 'id'))
                        ->searchable(),
                    Forms\Components\Select::make('scan_interval_minutes')
                        ->options([5 => 'Every 5 min', 10 => 'Every 10 min', 15 => 'Every 15 min', 30 => 'Every 30 min', 60 => 'Every 60 min'])
                        ->default(15),
                    Forms\Components\Select::make('publishing_mode')
                        ->options([
                            'full_auto' => 'Full Auto Publish',
                            'review_required' => 'Review Required',
                            'disabled' => 'Disabled',
                        ])
                        ->default('full_auto')
                        ->required(),
                    Forms\Components\Select::make('writing_style')
                        ->options([
                            'direct_feed' => 'Direct Feed / API Import (No AI Key Needed)',
                            'professional_newspaper' => 'Professional Newspaper (AI Rewrite)',
                            'standard_reporting' => 'Standard News Reporting (AI Rewrite)',
                            'editorial' => 'Editorial (AI Rewrite)',
                            'business' => 'Business News (AI Rewrite)',
                            'technology' => 'Technology News (AI Rewrite)',
                            'sports' => 'Sports News (AI Rewrite)',
                            'international' => 'International News (AI Rewrite)',
                        ])
                        ->default('direct_feed'),
                    Forms\Components\TextInput::make('rate_limit_per_hour')->numeric()->default(20),
                    Forms\Components\Toggle::make('is_enabled')->default(true),
                    Forms\Components\Toggle::make('generate_images')->default(true),
                    Forms\Components\Textarea::make('custom_writing_instructions')->columnSpanFull()->rows(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('source_type')->badge(),
                Tables\Columns\TextColumn::make('permission_status')
                    ->badge()
                    ->color(fn (string $state): string => in_array($state, AiNewsSource::PERMITTED_STATUSES, true) ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('publishing_mode')->badge(),
                Tables\Columns\IconColumn::make('is_enabled')->boolean(),
                Tables\Columns\TextColumn::make('last_successful_scan_at')->since()->label('Last Success'),
                Tables\Columns\TextColumn::make('last_error')->limit(30)->color('danger'),
            ])
            ->actions([
                Tables\Actions\Action::make('scan_now')
                    ->label('Scan Now')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->action(function (AiNewsSource $record, SourceMonitorService $monitor) {
                        $inline = $record->writing_style === 'direct_feed';
                        $scan = $monitor->scanSource($record, dispatchInline: $inline);
                        if ($scan->status === 'failed') {
                            Notification::make()
                                ->title('Scan failed')
                                ->body((string) ($scan->error_message ?: 'Unknown error during scan.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $suffix = $inline ? 'published' : 'queued for publishing';
                        Notification::make()
                            ->title("Scan {$scan->status}")
                            ->body("Found {$scan->items_found}, New {$scan->new_items} ({$suffix}), Duplicates {$scan->duplicates_skipped}")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAiNewsSources::route('/'),
        ];
    }
}
