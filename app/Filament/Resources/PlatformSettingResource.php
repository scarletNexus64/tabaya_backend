<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PlatformSettingResource\Pages;
use App\Filament\Resources\PlatformSettingResource\RelationManagers;
use App\Models\PlatformSetting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PlatformSettingResource extends Resource
{
    protected static ?string $model = PlatformSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Paramètres';

    protected static ?string $modelLabel = 'Paramètre';

    protected static ?string $pluralModelLabel = 'Paramètres';

    protected static ?string $navigationGroup = 'Gestion Financière';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informations du Paramètre')
                    ->schema([
                        Forms\Components\TextInput::make('key')
                            ->label('Clé')
                            ->required()
                            ->disabled(fn ($record) => $record !== null)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('group')
                            ->label('Groupe')
                            ->options([
                                'wallet' => 'Wallet',
                                'general' => 'Général',
                                'payment' => 'Paiement',
                            ])
                            ->required(),
                        Forms\Components\Select::make('type')
                            ->label('Type')
                            ->options([
                                'string' => 'Texte',
                                'decimal' => 'Décimal',
                                'integer' => 'Entier',
                                'boolean' => 'Booléen',
                                'json' => 'JSON',
                            ])
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make('Valeur')
                    ->schema([
                        Forms\Components\TextInput::make('value')
                            ->label('Valeur')
                            ->required()
                            ->numeric(fn ($get) => in_array($get('type'), ['decimal', 'integer']))
                            ->helperText('Pour les pourcentages, entrez la valeur en % (ex: 2.00 pour 2%)'),
                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('key')
                    ->label('Clé')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                Tables\Columns\BadgeColumn::make('group')
                    ->label('Groupe')
                    ->colors([
                        'primary' => 'wallet',
                        'success' => 'general',
                        'warning' => 'payment',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'wallet' => 'Wallet',
                        'general' => 'Général',
                        'payment' => 'Paiement',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('value')
                    ->label('Valeur')
                    ->formatStateUsing(function ($record) {
                        $value = $record->value;
                        if ($record->type === 'decimal' && str_contains($record->key, 'percentage')) {
                            return $value . ' %';
                        }
                        if ($record->type === 'decimal' && str_contains($record->key, 'amount')) {
                            return number_format($value, 0, ',', ' ') . ' XAF';
                        }
                        if ($record->key === 'fcfa_to_usd_exchange_rate') {
                            return '1 USD = ' . number_format($value, 0, ',', ' ') . ' FCFA';
                        }
                        if ($record->key === 'paypal_min_amount_usd') {
                            return '$' . number_format($value, 2) . ' USD';
                        }
                        return $value;
                    })
                    ->searchable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->limit(50)
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Modifié le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('group')
                    ->label('Groupe')
                    ->options([
                        'wallet' => 'Wallet',
                        'general' => 'Général',
                        'payment' => 'Paiement',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                // Disable bulk delete for settings
            ])
            ->defaultGroup('group');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlatformSettings::route('/'),
            'create' => Pages\CreatePlatformSetting::route('/create'),
            'edit' => Pages\EditPlatformSetting::route('/{record}/edit'),
        ];
    }
}
