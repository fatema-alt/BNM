<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomepageSlotResource\Pages;
use App\Models\Article;
use App\Models\HomepageSlot;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HomepageSlotResource extends Resource
{
    protected static ?string $model = HomepageSlot::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Homepage Slots';

    public static function canViewAny(): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canView(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canCreate(): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canEdit(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canDelete(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canDeleteAny(): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('locale')
                ->options(['bn' => 'বাংলা', 'en' => 'English'])
                ->default('bn')
                ->live()
                ->required(),
            Forms\Components\Select::make('slot_group')
                ->options([
                    'hero_lead' => 'Hero Lead (Top Center 1)',
                    'hero_left' => 'Hero Left Rail',
                    'hero_sub' => 'Hero Sub-Grid',
                    'video_top' => 'Header Video/Reel Teasers (3)',
                    'opinion_rail' => 'Right Opinion / Feature Rail',
                ])
                ->required(),
            Forms\Components\Select::make('article_id')
                ->label('Article')
                ->options(fn (Forms\Get $get) => Article::published()
                    ->where('locale', $get('locale') ?? 'bn')
                    ->latest('published_at')
                    ->limit(100)
                    ->pluck('title', 'id'))
                ->searchable()
                ->required(),
            Forms\Components\TextInput::make('position')->numeric()->default(1)->required(),
            Forms\Components\DateTimePicker::make('expires_at')->label('Expires At (Optional)'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('locale')->badge(),
                Tables\Columns\TextColumn::make('slot_group')->badge(),
                Tables\Columns\TextColumn::make('position')->sortable(),
                Tables\Columns\TextColumn::make('article.title')->limit(50)->searchable(),
                Tables\Columns\TextColumn::make('expires_at')->dateTime('d M H:i'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('locale')->options(['bn' => 'বাংলা', 'en' => 'English']),
                Tables\Filters\SelectFilter::make('slot_group')->options([
                    'hero_lead' => 'Hero Lead',
                    'hero_left' => 'Hero Left Rail',
                    'hero_sub' => 'Hero Sub-Grid',
                    'video_top' => 'Header Video Teasers',
                    'opinion_rail' => 'Right Opinion Rail',
                ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageHomepageSlots::route('/'),
        ];
    }
}
