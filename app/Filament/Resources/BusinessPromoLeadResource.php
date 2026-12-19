<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BusinessPromoLeadResource\Pages;
use App\Models\BusinessPromoLead;
use App\Support\PermissionMatrix;
use App\Support\PromoLandingConfig;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusinessPromoLeadResource extends Resource
{
    protected static ?string $model = BusinessPromoLead::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Audience & Growth';

    protected static ?string $navigationLabel = 'Business Promo Leads';

    protected static ?string $modelLabel = 'Business Promo Lead';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth()->user()?->role === 'super_admin'
            || PermissionMatrix::userCan('edit_all_articles')
            || PermissionMatrix::userCan('publish_article');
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
        return auth()->user()?->role === 'super_admin' || PermissionMatrix::userCan('delete_article');
    }

    public static function canDeleteAny(): bool
    {
        return static::canDelete(new BusinessPromoLead());
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Business & Contact')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('owner_name')->required()->maxLength(120),
                    Forms\Components\TextInput::make('business_name')->required()->maxLength(160),
                    Forms\Components\TextInput::make('phone')->tel()->required()->maxLength(32),
                    Forms\Components\TextInput::make('whatsapp_number')->tel()->maxLength(32),
                    Forms\Components\TextInput::make('email')->email()->maxLength(160),
                    Forms\Components\TextInput::make('business_category')->required()->maxLength(80),
                    Forms\Components\TextInput::make('district_city')->required()->maxLength(80),
                    Forms\Components\TextInput::make('monthly_revenue_range')->maxLength(60),
                    Forms\Components\TextInput::make('promotion_goal')->maxLength(80),
                    Forms\Components\TextInput::make('facebook_page_url')->url()->maxLength(500),
                    Forms\Components\TextInput::make('website_url')->url()->maxLength(500),
                    Forms\Components\Textarea::make('business_story')->rows(3)->columnSpanFull(),
                ]),
            Forms\Components\Section::make('Pipeline & Retargeting Attribution')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options(BusinessPromoLead::STATUSES)
                        ->default('new')
                        ->required(),
                    Forms\Components\DatePicker::make('booked_date')
                        ->label('Booked Date'),
                    Forms\Components\Select::make('booked_time')
                        ->label('Booked Time')
                        ->options(fn (): array => collect(PromoLandingConfig::calendar()['time_slots'] ?? [])
                            ->mapWithKeys(fn (string $slot): array => [$slot => PromoLandingConfig::formatTimeSlot($slot, 'en')])
                            ->all()),
                    Forms\Components\DateTimePicker::make('contacted_at'),
                    Forms\Components\Textarea::make('admin_notes')->rows(2)->columnSpanFull(),
                    Forms\Components\TextInput::make('utm_source')->disabled(),
                    Forms\Components\TextInput::make('utm_medium')->disabled(),
                    Forms\Components\TextInput::make('utm_campaign')->disabled(),
                    Forms\Components\TextInput::make('fbclid')->disabled(),
                    Forms\Components\TextInput::make('gclid')->disabled(),
                    Forms\Components\TextInput::make('locale')->disabled(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('business_name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('owner_name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('business_category')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('district_city')
                    ->searchable(),
                Tables\Columns\TextColumn::make('booked_date')
                    ->label('Booked Date')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('booked_time')
                    ->label('Slot')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): ?string => $state ? PromoLandingConfig::formatTimeSlot($state, 'en') : null),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'info',
                        'contacted' => 'warning',
                        'scheduled', 'filmed' => 'primary',
                        'published' => 'success',
                        'declined' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => BusinessPromoLead::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('utm_campaign')
                    ->label('Campaign')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y, g:i A', 'Asia/Dhaka')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(BusinessPromoLead::STATUSES),
                Tables\Filters\SelectFilter::make('district_city')
                    ->options(fn () => BusinessPromoLead::query()->distinct()->pluck('district_city', 'district_city')->toArray()),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export_retargeting_csv')
                    ->label('Export Retargeting CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function (): StreamedResponse {
                        return response()->streamDownload(function (): void {
                            $out = fopen('php://output', 'w');
                            fputcsv($out, [
                                'email',
                                'phone',
                                'fn',
                                'ln',
                                'ct',
                                'country',
                                'business_name',
                                'business_category',
                                'monthly_revenue_range',
                                'promotion_goal',
                                'utm_source',
                                'utm_campaign',
                                'booked_date',
                                'booked_time',
                                'status',
                                'created_at',
                            ]);

                            BusinessPromoLead::query()
                                ->where('consent_marketing', true)
                                ->orderByDesc('id')
                                ->chunk(500, function ($leads) use ($out): void {
                                    foreach ($leads as $lead) {
                                        $parts = preg_split('/\s+/', trim($lead->owner_name), 2);
                                        $fn = $parts[0] ?? '';
                                        $ln = $parts[1] ?? '';

                                        fputcsv($out, [
                                            $lead->email ?? '',
                                            $lead->phone,
                                            $fn,
                                            $ln,
                                            $lead->district_city,
                                            'BD',
                                            $lead->business_name,
                                            $lead->business_category,
                                            $lead->monthly_revenue_range ?? '',
                                            $lead->promotion_goal ?? '',
                                            $lead->utm_source ?? '',
                                            $lead->utm_campaign ?? '',
                                            $lead->booked_date?->toDateString() ?? '',
                                            $lead->booked_time ?? '',
                                            $lead->status,
                                            $lead->created_at?->toIso8601String(),
                                        ]);
                                    }
                                });

                            fclose($out);
                        }, 'bnm-business-promo-retargeting-' . now()->format('Y-m-d') . '.csv', [
                            'Content-Type' => 'text/csv; charset=UTF-8',
                        ]);
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBusinessPromoLeads::route('/'),
        ];
    }
}
