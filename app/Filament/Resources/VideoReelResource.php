<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VideoReelResource\Pages;
use App\Models\VideoReel;
use App\Services\Portal\VideoMetadataFetcher;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VideoReelResource extends Resource
{
    protected static ?string $model = VideoReel::class;

    protected static ?string $navigationIcon = 'heroicon-o-film';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Videos & Reels';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        return PermissionMatrix::userCan('edit_all_articles') || PermissionMatrix::userCan('publish_article');
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function canDeleteAny(): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('url')
                ->label('YouTube / Facebook / TikTok URL')
                ->url()
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Forms\Set $set) {
                    if (blank($state)) {
                        return;
                    }
                    $meta = app(VideoMetadataFetcher::class)->fetch($state);
                    $set('platform', $meta['platform']);
                    if (filled($meta['title'])) {
                        $set('title', $meta['title']);
                    }
                    if (filled($meta['thumbnail_url'])) {
                        $set('thumbnail_url', $meta['thumbnail_url']);
                    }
                })
                ->columnSpanFull(),
            Forms\Components\Select::make('platform')
                ->options([
                    'youtube' => 'YouTube',
                    'facebook' => 'Facebook Reels / Video',
                    'tiktok' => 'TikTok',
                ])
                ->default('youtube')
                ->required(),
            Forms\Components\Select::make('locale')
                ->options(['bn' => 'Bangla (bn)', 'en' => 'English (en)'])
                ->default('bn')
                ->required(),
            Forms\Components\TextInput::make('title')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('thumbnail_url')
                ->label('Thumbnail URL (auto-fetched or custom)')
                ->url()
                ->maxLength(500)
                ->columnSpanFull(),
            Forms\Components\Toggle::make('show_on_homepage')
                ->label('Show on Homepage')
                ->default(true),
            Forms\Components\TextInput::make('sort_order')
                ->numeric()
                ->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('thumbnail_url')->label('Thumb')->square(),
                Tables\Columns\TextColumn::make('title')->searchable()->limit(55),
                Tables\Columns\TextColumn::make('platform')->badge(),
                Tables\Columns\TextColumn::make('locale')->badge(),
                Tables\Columns\ToggleColumn::make('show_on_homepage')->label('Homepage'),
                Tables\Columns\TextColumn::make('created_at')->since(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageVideoReels::route('/'),
        ];
    }
}
