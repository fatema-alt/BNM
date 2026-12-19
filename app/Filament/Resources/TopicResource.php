<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TopicResource\Pages;
use App\Models\Topic;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TopicResource extends Resource
{
    protected static ?string $model = Topic::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Topics & Series';

    protected static ?int $navigationSort = 9;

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
            Forms\Components\TextInput::make('name_bn')->label('Topic Name (Bangla)')->required(),
            Forms\Components\TextInput::make('name_en')
                ->label('Topic Name (English)')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, Forms\Set $set) => filled($state) ? $set('slug', Str::slug($state)) : null),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Forms\Components\Toggle::make('is_active')->default(true),
            Forms\Components\Textarea::make('description_bn')->rows(2),
            Forms\Components\Textarea::make('description_en')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name_bn')->searchable(),
                Tables\Columns\TextColumn::make('name_en')->searchable(),
                Tables\Columns\TextColumn::make('slug'),
                Tables\Columns\TextColumn::make('articles_count')->counts('articles')->label('Articles'),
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
            'index' => Pages\ManageTopics::route('/'),
        ];
    }
}
