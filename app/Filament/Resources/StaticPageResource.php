<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StaticPageResource\Pages;
use App\Models\StaticPage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StaticPageResource extends Resource
{
    protected static ?string $model = StaticPage::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Static Pages';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('slug')
                ->required()
                ->unique(ignoreRecord: true)
                ->disabled(fn (string $operation): bool => $operation === 'edit'),
            Forms\Components\Toggle::make('is_published')->default(true),
            Forms\Components\TextInput::make('title_bn')->label('Title (Bangla)')->required(),
            Forms\Components\TextInput::make('title_en')->label('Title (English)')->required(),
            Forms\Components\RichEditor::make('body_bn')->label('Content (Bangla)')->required()->columnSpanFull(),
            Forms\Components\RichEditor::make('body_en')->label('Content (English)')->required()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('slug')->badge()->searchable(),
                Tables\Columns\TextColumn::make('title_bn')->label('Bangla Title')->searchable(),
                Tables\Columns\TextColumn::make('title_en')->label('English Title')->searchable(),
                Tables\Columns\IconColumn::make('is_published')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->since(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageStaticPages::route('/'),
        ];
    }
}
