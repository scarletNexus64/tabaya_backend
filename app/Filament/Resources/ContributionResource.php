<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContributionResource\Pages;
use App\Models\Contribution;
use App\Models\Campaign;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContributionResource extends Resource
{
    protected static ?string $model = Contribution::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Contributions';

    protected static ?string $modelLabel = 'contribution';

    protected static ?string $pluralModelLabel = 'contributions';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informations de la Contribution')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Contributeur')
                            ->options(User::pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('campaign_id')
                            ->label('Campagne')
                            ->options(Campaign::pluck('title', 'id'))
                            ->required()
                            ->searchable(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Montant (FCFA)')
                            ->required()
                            ->numeric()
                            ->prefix('FCFA')
                            ->minValue(0),
                        Forms\Components\Select::make('status')
                            ->label('Statut')
                            ->options([
                                'pending' => 'En Attente',
                                'completed' => 'Complétée',
                                'failed' => 'Échouée',
                                'refunded' => 'Remboursée',
                            ])
                            ->required()
                            ->default('pending'),
                    ])->columns(2),

                Forms\Components\Section::make('Informations de Paiement')
                    ->schema([
                        Forms\Components\Select::make('payment_method')
                            ->label('Méthode de Paiement')
                            ->options([
                                'mobile_money' => 'Mobile Money',
                                'bank_card' => 'Carte Bancaire',
                                'bank_transfer' => 'Virement Bancaire',
                                'cash' => 'Espèces',
                            ]),
                        Forms\Components\TextInput::make('transaction_id')
                            ->label('ID de Transaction')
                            ->maxLength(255),
                        Forms\Components\DateTimePicker::make('payment_date')
                            ->label('Date de Paiement'),
                    ])->columns(3),

                Forms\Components\Section::make('Détails')
                    ->schema([
                        Forms\Components\Toggle::make('is_anonymous')
                            ->label('Contribution Anonyme')
                            ->default(false),
                        Forms\Components\Textarea::make('message')
                            ->label('Message')
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Contributeur')
                    ->searchable()
                    ->sortable()
                    ->getStateUsing(fn ($record) => $record->is_anonymous ? 'Anonyme' : $record->user->name),
                Tables\Columns\TextColumn::make('campaign.title')
                    ->label('Campagne')
                    ->searchable()
                    ->sortable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Montant')
                    ->money('XOF')
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Méthode')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'mobile_money' => 'Mobile Money',
                        'bank_card' => 'Carte Bancaire',
                        'bank_transfer' => 'Virement',
                        'cash' => 'Espèces',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'completed' => 'success',
                        'failed' => 'danger',
                        'refunded' => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'En Attente',
                        'completed' => 'Complétée',
                        'failed' => 'Échouée',
                        'refunded' => 'Remboursée',
                        default => $state,
                    }),
                Tables\Columns\IconColumn::make('is_anonymous')
                    ->label('Anonyme')
                    ->boolean(),
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Date de Paiement')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'pending' => 'En Attente',
                        'completed' => 'Complétée',
                        'failed' => 'Échouée',
                        'refunded' => 'Remboursée',
                    ]),
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Méthode de Paiement')
                    ->options([
                        'mobile_money' => 'Mobile Money',
                        'bank_card' => 'Carte Bancaire',
                        'bank_transfer' => 'Virement Bancaire',
                        'cash' => 'Espèces',
                    ]),
                Tables\Filters\TernaryFilter::make('is_anonymous')
                    ->label('Anonyme'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListContributions::route('/'),
            'create' => Pages\CreateContribution::route('/create'),
            'view' => Pages\ViewContribution::route('/{record}'),
            'edit' => Pages\EditContribution::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes();
    }
}
