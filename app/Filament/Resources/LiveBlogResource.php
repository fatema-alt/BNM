<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LiveBlogResource\Pages;
use App\Models\LiveBlog;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LiveBlogResource extends Resource
{
    protected static ?string $model = LiveBlog::class;

    protected static ?string $navigationIcon = 'heroicon-o-signal';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Live Blogs';

    protected static ?int $navigationSort = 8;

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
            Forms\Components\Select::make('locale')
                ->options(['bn' => 'Bangla (bn)', 'en' => 'English (en)'])
                ->default('bn')
                ->required(),
            Forms\Components\Toggle::make('is_live')->label('Currently Live')->default(true),
            Forms\Components\TextInput::make('title')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, Forms\Set $set, ?string $old) => filled($state) ? $set('slug', Str::slug($state) ?: 'live-' . time()) : null),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Forms\Components\Textarea::make('summary')->rows(2)->columnSpanFull(),
            Forms\Components\Repeater::make('entries')
                ->relationship()
                ->label('Live Updates')
                ->schema([
                    Forms\Components\TextInput::make('title')->label('Update Headline (optional)'),
                    Forms\Components\Toggle::make('is_pinned')->label('Pin at Top')->default(false),
                    Forms\Components\DateTimePicker::make('published_at')->default(now()),
                    Forms\Components\RichEditor::make('body')->required()->columnSpanFull(),
                ])
                ->columns(3)
                ->defaultItems(1)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('started_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->limit(55),
                Tables\Columns\TextColumn::make('locale')->badge(),
                Tables\Columns\ToggleColumn::make('is_live')->label('Live'),
                Tables\Columns\TextColumn::make('entries_count')->counts('entries')->label('Updates'),
                Tables\Columns\TextColumn::make('started_at')->since(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLiveBlogs::route('/'),
        ];
    }
}
