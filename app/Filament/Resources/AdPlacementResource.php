<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AdPlacementResource\Pages;
use App\Models\AdPlacement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AdPlacementResource extends Resource
{
    protected static ?string $model = AdPlacement::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Layout & Ads';

    public static function canViewAny(): bool
    {
        return \App\Support\PermissionMatrix::userCan('manage_ads');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->required(),
            Forms\Components\Select::make('zone')
                ->options([
                    'header_banner' => 'Top Leaderboard (728x90)',
                    'sidebar_top' => 'Right Sidebar (300x250)',
                    'in_article' => 'In-Article Native Banner',
                    'footer_anchor' => 'Bottom Anchor Slot',
                ])
                ->required(),
            Forms\Components\Select::make('locale')
                ->options(['all' => 'All Editions', 'bn' => 'বাংলা Only', 'en' => 'English Only'])
                ->default('all')
                ->required(),
            Forms\Components\Select::make('type')
                ->options(['image' => 'Image Banner', 'html_script' => 'AdSense / HTML Script'])
                ->default('image')
                ->live()
                ->required(),
            Forms\Components\FileUpload::make('image_path')
                ->image()
                ->directory('ads')
                ->visible(fn (Forms\Get $get): bool => $get('type') === 'image'),
            Forms\Components\TextInput::make('target_url')
                ->url()
                ->visible(fn (Forms\Get $get): bool => $get('type') === 'image'),
            Forms\Components\Textarea::make('code_snippet')
                ->rows(4)
                ->visible(fn (Forms\Get $get): bool => $get('type') === 'html_script'),
            Forms\Components\DateTimePicker::make('starts_at'),
            Forms\Components\DateTimePicker::make('ends_at'),
            Forms\Components\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('zone')->badge(),
                Tables\Columns\TextColumn::make('locale')->badge(),
                Tables\Columns\TextColumn::make('type'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAdPlacements::route('/'),
        ];
    }
}
