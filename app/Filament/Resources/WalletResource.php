<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WalletResource\Pages;
use App\Filament\Resources\WalletResource\RelationManagers;
use App\Models\Wallet;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class WalletResource extends Resource
{
    protected static ?string $model = Wallet::class;

    protected static ?string $navigationIcon = 'heroicon-o-wallet';

    protected static ?string $navigationLabel = 'Portefeuilles';

    protected static ?string $modelLabel = 'Portefeuille';

    protected static ?string $pluralModelLabel = 'Portefeuilles';

    protected static ?string $navigationGroup = 'Gestion Financière';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informations Wallet')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabled(fn ($record) => $record !== null),
                        Forms\Components\TextInput::make('balance')
                            ->label('Solde')
                            ->numeric()
                            ->prefix('XAF')
                            ->minValue(0)
                            ->step(0.01)
                            ->default(0)
                            ->helperText('Modifiez le solde avec précaution'),
                        Forms\Components\Select::make('status')
                            ->label('Statut')
                            ->options([
                                'active' => 'Actif',
                                'suspended' => 'Suspendu',
                                'frozen' => 'Gelé',
                            ])
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make('Statistiques')
                    ->schema([
                        Forms\Components\TextInput::make('total_deposited')
                            ->label('Total Déposé')
                            ->numeric()
                            ->prefix('XAF')
                            ->disabled()
                            ->default(0),
                        Forms\Components\TextInput::make('total_withdrawn')
                            ->label('Total Retiré')
                            ->numeric()
                            ->prefix('XAF')
                            ->disabled()
                            ->default(0),
                        Forms\Components\TextInput::make('total_contributed')
                            ->label('Total Contribué')
                            ->numeric()
                            ->prefix('XAF')
                            ->disabled()
                            ->default(0),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Utilisateur')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('balance')
                    ->label('Solde')
                    ->money('XAF')
                    ->sortable()
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('XAF')
                            ->label('Total'),
                    ]),
                Tables\Columns\TextColumn::make('total_deposited')
                    ->label('Total Déposé')
                    ->money('XAF')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('total_withdrawn')
                    ->label('Total Retiré')
                    ->money('XAF')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('total_contributed')
                    ->label('Total Contribué')
                    ->money('XAF')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Statut')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'suspended',
                        'danger' => 'frozen',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Actif',
                        'suspended' => 'Suspendu',
                        'frozen' => 'Gelé',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'active' => 'Actif',
                        'suspended' => 'Suspendu',
                        'frozen' => 'Gelé',
                    ]),
                Tables\Filters\Filter::make('has_balance')
                    ->label('Avec solde')
                    ->query(fn (Builder $query): Builder => $query->where('balance', '>', 0)),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('balance', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWallets::route('/'),
            'create' => Pages\CreateWallet::route('/create'),
            'edit' => Pages\EditWallet::route('/{record}/edit'),
        ];
    }
}
