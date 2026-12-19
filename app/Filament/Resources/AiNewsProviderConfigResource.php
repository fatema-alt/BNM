<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AiNewsProviderConfigResource\Pages;
use App\Models\AiNewsProviderConfig;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AiNewsProviderConfigResource extends Resource
{
    protected static ?string $model = AiNewsProviderConfig::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'AI Newsroom';

    protected static ?string $navigationLabel = 'AI Providers';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return \App\Support\PermissionMatrix::userCan('manage_ai');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\Select::make('capability')->options(['text' => 'Text Generation', 'image' => 'Image Generation'])->required(),
            Forms\Components\Select::make('provider')->options(['openai' => 'OpenAI', 'gemini' => 'Google Gemini', 'mock' => 'Mock (Testing / Offline)'])->required(),
            Forms\Components\TextInput::make('api_key')
                ->password()
                ->formatStateUsing(fn () => null)
                ->placeholder('Leave blank to keep existing key')
                ->dehydrated(fn ($state) => filled($state)),
            Forms\Components\TextInput::make('model')->required()->placeholder('gpt-4o-mini / gemini-2.5-flash / dall-e-3'),
            Forms\Components\TextInput::make('temperature')->numeric()->default(0.30),
            Forms\Components\TextInput::make('max_tokens')->numeric()->default(2000),
            Forms\Components\TextInput::make('timeout_seconds')->numeric()->default(45),
            Forms\Components\TextInput::make('retry_limit')->numeric()->default(3),
            Forms\Components\TextInput::make('image_quality')->default('standard'),
            Forms\Components\TextInput::make('image_size')->default('1792x1024'),
            Forms\Components\TextInput::make('image_style')->default('editorial illustration'),
            Forms\Components\TextInput::make('monthly_budget_usd')->numeric()->default(50.00),
            Forms\Components\Toggle::make('is_default'),
            Forms\Components\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('capability')->badge(),
                Tables\Columns\TextColumn::make('provider')->badge(),
                Tables\Columns\TextColumn::make('model'),
                Tables\Columns\TextColumn::make('current_month_spend_usd')->prefix('$')->label('Month Spend'),
                Tables\Columns\TextColumn::make('monthly_budget_usd')->prefix('$')->label('Budget'),
                Tables\Columns\IconColumn::make('is_default')->boolean(),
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
            'index' => Pages\ManageAiNewsProviders::route('/'),
        ];
    }
}
