<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WithdrawalResource\Pages;
use App\Models\Withdrawal;
use App\Models\Campaign;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WithdrawalResource extends Resource
{
    protected static ?string $model = Withdrawal::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationLabel = 'Retraits';

    protected static ?string $modelLabel = 'retrait';

    protected static ?string $pluralModelLabel = 'retraits';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informations du Retrait')
                    ->schema([
                        Forms\Components\Select::make('campaign_id')
                            ->label('Campagne')
                            ->options(Campaign::pluck('title', 'id'))
                            ->required()
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $campaign = Campaign::find($state);
                                    if ($campaign) {
                                        $set('user_id', $campaign->user_id);
                                        // Montant disponible = montant collecté - retraits déjà effectués
                                        $alreadyWithdrawn = Withdrawal::where('campaign_id', $state)
                                            ->whereIn('status', ['approved', 'processing', 'completed'])
                                            ->sum('amount');
                                        $available = $campaign->current_amount - $alreadyWithdrawn;
                                        $set('available_amount', number_format($available, 0, ',', ' ') . ' FCFA');
                                    }
                                }
                            }),
                        Forms\Components\Select::make('user_id')
                            ->label('Porteur de Projet')
                            ->options(User::where('role', 'project_owner')->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\Placeholder::make('available_amount')
                            ->label('Montant Disponible')
                            ->content('Sélectionnez une campagne'),
                    ])->columns(3),

                Forms\Components\Section::make('Montants')
                    ->schema([
                        Forms\Components\TextInput::make('amount')
                            ->label('Montant à Retirer (FCFA)')
                            ->required()
                            ->numeric()
                            ->prefix('FCFA')
                            ->minValue(0)
                            ->reactive()
                            ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                                $paymentMethod = $get('payment_method') ?? 'mobile_money';
                                $fees = Withdrawal::calculateFees((float)$state, $paymentMethod);
                                $netAmount = (float)$state - $fees;
                                $set('fees', $fees);
                                $set('net_amount', $netAmount);
                            }),
                        Forms\Components\TextInput::make('fees')
                            ->label('Frais (FCFA)')
                            ->numeric()
                            ->prefix('FCFA')
                            ->disabled()
                            ->dehydrated()
                            ->default(0),
                        Forms\Components\TextInput::make('net_amount')
                            ->label('Montant Net à Recevoir (FCFA)')
                            ->numeric()
                            ->prefix('FCFA')
                            ->disabled()
                            ->dehydrated(),
                    ])->columns(3),

                Forms\Components\Section::make('Informations de Paiement')
                    ->schema([
                        Forms\Components\Select::make('payment_method')
                            ->label('Méthode de Paiement')
                            ->options([
                                'mobile_money' => 'Mobile Money',
                                'bank_transfer' => 'Virement Bancaire',
                                'cash' => 'Espèces',
                            ])
                            ->required()
                            ->default('mobile_money')
                            ->reactive()
                            ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                                $amount = (float)($get('amount') ?? 0);
                                $fees = Withdrawal::calculateFees($amount, $state);
                                $netAmount = $amount - $fees;
                                $set('fees', $fees);
                                $set('net_amount', $netAmount);
                            }),
                        Forms\Components\TextInput::make('phone_number')
                            ->label('Numéro de Téléphone')
                            ->tel()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('status')
                            ->label('Statut')
                            ->options([
                                'pending' => 'En Attente',
                                'approved' => 'Approuvé',
                                'processing' => 'En Traitement',
                                'completed' => 'Terminé',
                                'rejected' => 'Rejeté',
                                'failed' => 'Échoué',
                            ])
                            ->required()
                            ->default('pending'),
                    ])->columns(3),

                Forms\Components\Section::make('Détails')
                    ->schema([
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('Raison du Rejet')
                            ->maxLength(65535)
                            ->visible(fn (Forms\Get $get) => $get('status') === 'rejected'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->maxLength(65535),
                    ])->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')
                    ->label('Référence')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('campaign.title')
                    ->label('Campagne')
                    ->searchable()
                    ->sortable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Porteur de Projet')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Montant')
                    ->money('XOF')
                    ->sortable(),
                Tables\Columns\TextColumn::make('fees')
                    ->label('Frais')
                    ->money('XOF')
                    ->sortable(),
                Tables\Columns\TextColumn::make('net_amount')
                    ->label('Montant Net')
                    ->money('XOF')
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Méthode')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'mobile_money' => 'Mobile Money',
                        'bank_transfer' => 'Virement',
                        'cash' => 'Espèces',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'info',
                        'processing' => 'primary',
                        'completed' => 'success',
                        'rejected' => 'danger',
                        'failed' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'En Attente',
                        'approved' => 'Approuvé',
                        'processing' => 'En Traitement',
                        'completed' => 'Terminé',
                        'rejected' => 'Rejeté',
                        'failed' => 'Échoué',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Demandé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('completed_at')
                    ->label('Terminé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'pending' => 'En Attente',
                        'approved' => 'Approuvé',
                        'processing' => 'En Traitement',
                        'completed' => 'Terminé',
                        'rejected' => 'Rejeté',
                        'failed' => 'Échoué',
                    ]),
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Méthode de Paiement')
                    ->options([
                        'mobile_money' => 'Mobile Money',
                        'bank_transfer' => 'Virement Bancaire',
                        'cash' => 'Espèces',
                    ]),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('approve')
                    ->label('Approuver')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Withdrawal $record) {
                        $record->update([
                            'status' => 'approved',
                            'approved_at' => now(),
                            'approved_by' => auth()->id(),
                        ]);
                    })
                    ->visible(fn (Withdrawal $record) => $record->status === 'pending'),
                Tables\Actions\Action::make('reject')
                    ->label('Rejeter')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('Raison du Rejet')
                            ->required(),
                    ])
                    ->action(function (Withdrawal $record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'rejection_reason' => $data['rejection_reason'],
                        ]);
                    })
                    ->visible(fn (Withdrawal $record) => $record->status === 'pending'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListWithdrawals::route('/'),
            'create' => Pages\CreateWithdrawal::route('/create'),
            'view' => Pages\ViewWithdrawal::route('/{record}'),
            'edit' => Pages\EditWithdrawal::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes();
    }
}
