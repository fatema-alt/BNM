<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AiNewsAutomationRuleResource\Pages;
use App\Models\AiNewsAutomationRule;
use App\Models\Category;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AiNewsAutomationRuleResource extends Resource
{
    protected static ?string $model = AiNewsAutomationRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationGroup = 'AI Newsroom';

    protected static ?string $navigationLabel = 'Category Rules';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        return PermissionMatrix::userCan('manage_ai');
    }

    public static function canView(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ai');
    }

    public static function canCreate(): bool
    {
        return PermissionMatrix::userCan('manage_ai');
    }

    public static function canEdit(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ai');
    }

    public static function canDelete(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ai');
    }

    public static function canDeleteAny(): bool
    {
        return PermissionMatrix::userCan('manage_ai');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\Select::make('locale')->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->required(),
            Forms\Components\Select::make('category_id')
                ->label('Target Category')
                ->options(fn () => Category::where('is_active', true)->pluck('name_bn', 'id'))
                ->searchable()
                ->required(),
            Forms\Components\TagsInput::make('keywords')->required(),
            Forms\Components\TextInput::make('priority')->numeric()->default(10),
            Forms\Components\Textarea::make('writing_instructions')->rows(2),
            Forms\Components\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('priority')
            ->columns([
                Tables\Columns\TextColumn::make('priority')->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('locale')->badge(),
                Tables\Columns\TextColumn::make('category.name_bn')->label('Category'),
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
            'index' => Pages\ManageAiNewsRules::route('/'),
        ];
    }
}
