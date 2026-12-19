<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RedirectRuleResource\Pages;
use App\Models\RedirectRule;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RedirectRuleResource extends Resource
{
    protected static ?string $model = RedirectRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Redirects';

    protected static ?int $navigationSort = 8;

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
            Forms\Components\TextInput::make('from_path')
                ->label('From Path (e.g. /old-slug)')
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('to_url')
                ->label('Target Path or URL (e.g. /new-slug)')
                ->required(),
            Forms\Components\Select::make('status_code')
                ->options([301 => '301 Permanent', 302 => '302 Temporary'])
                ->default(301),
            Forms\Components\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('hits', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('from_path')->searchable(),
                Tables\Columns\TextColumn::make('to_url')->searchable(),
                Tables\Columns\TextColumn::make('status_code')->badge(),
                Tables\Columns\TextColumn::make('hits')->numeric(),
                Tables\Columns\ToggleColumn::make('is_active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRedirectRules::route('/'),
        ];
    }
}
