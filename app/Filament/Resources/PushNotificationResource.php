<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PushNotificationResource\Pages;
use App\Models\PushNotification;
use App\Models\User;
use App\Models\UserNotification;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class PushNotificationResource extends Resource
{
    protected static ?string $model = PushNotification::class;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Notifications Push';

    protected static ?string $modelLabel = 'Notification Push';

    protected static ?string $pluralModelLabel = 'Notifications Push';

    protected static ?string $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Type d\'envoi')
                    ->schema([
                        Forms\Components\Radio::make('send_type')
                            ->label('Destinataire')
                            ->options([
                                'individual' => 'Utilisateur spécifique',
                                'mass' => 'Envoi en masse (tous les utilisateurs)',
                            ])
                            ->default('individual')
                            ->live()
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Select::make('user_id')
                            ->label('Utilisateur')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->visible(fn (Forms\Get $get) => $get('send_type') === 'individual')
                            ->helperText('Sélectionnez l\'utilisateur qui recevra cette notification'),
                    ])
                    ->columns(1),

                Forms\Components\Section::make('Contenu de la notification')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Titre de la notification'),

                        Forms\Components\Textarea::make('content')
                            ->label('Message')
                            ->required()
                            ->rows(4)
                            ->maxLength(500)
                            ->placeholder('Contenu du message à envoyer')
                            ->helperText('Maximum 500 caractères'),
                    ])
                    ->columns(1),

                Forms\Components\Section::make('Options avancées')
                    ->schema([
                        Forms\Components\DateTimePicker::make('scheduled_at')
                            ->label('Planifier l\'envoi')
                            ->helperText('Laisser vide pour un envoi immédiat')
                            ->nullable()
                            ->minDate(now()),

                        Forms\Components\KeyValue::make('data')
                            ->label('Données additionnelles')
                            ->helperText('Métadonnées JSON (optionnel) - ex: deep links, actions personnalisées')
                            ->nullable()
                            ->addButtonLabel('Ajouter une donnée'),
                    ])
                    ->collapsed()
                    ->columns(1),

                Forms\Components\Section::make('Statistiques')
                    ->schema([
                        Forms\Components\Placeholder::make('status')
                            ->label('Statut')
                            ->content(fn (?PushNotification $record) => $record?->status_label ?? 'Brouillon'),

                        Forms\Components\Placeholder::make('sent_at')
                            ->label('Envoyé le')
                            ->content(fn (?PushNotification $record) => $record?->sent_at?->format('d/m/Y H:i') ?? '-'),

                        Forms\Components\Placeholder::make('recipients_count')
                            ->label('Nombre de destinataires')
                            ->content(fn (?PushNotification $record) => $record?->recipients_count ?? 0),

                        Forms\Components\Placeholder::make('sent_count')
                            ->label('Envoyés avec succès')
                            ->content(fn (?PushNotification $record) => $record?->sent_count ?? 0),

                        Forms\Components\Placeholder::make('failed_count')
                            ->label('Échecs')
                            ->content(fn (?PushNotification $record) => $record?->failed_count ?? 0),
                    ])
                    ->visible(fn (?PushNotification $record) => $record !== null)
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(30)
                    ->tooltip(fn (PushNotification $record) => $record->title),

                Tables\Columns\TextColumn::make('content')
                    ->label('Message')
                    ->limit(50)
                    ->searchable()
                    ->toggleable()
                    ->tooltip(fn (PushNotification $record) => $record->content),

                Tables\Columns\BadgeColumn::make('send_type')
                    ->label('Type')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'individual' => 'Individuel',
                        'mass' => 'Masse',
                        default => $state,
                    })
                    ->colors([
                        'primary' => 'individual',
                        'success' => 'mass',
                    ]),

                Tables\Columns\TextColumn::make('recipient_name')
                    ->label('Destinataire')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy('send_type', $direction);
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('user', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        });
                    }),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Statut')
                    ->formatStateUsing(fn (PushNotification $record): string => $record->status_label)
                    ->colors([
                        'gray' => 'draft',
                        'warning' => 'scheduled',
                        'info' => 'sending',
                        'success' => 'sent',
                        'danger' => 'failed',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('recipients_count')
                    ->label('Destinataires')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('sent_count')
                    ->label('Envoyés')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('scheduled_at')
                    ->label('Planifié pour')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('sent_at')
                    ->label('Envoyé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Créé par')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('send_type')
                    ->label('Type d\'envoi')
                    ->options([
                        'individual' => 'Individuel',
                        'mass' => 'En masse',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'draft' => 'Brouillon',
                        'scheduled' => 'Planifié',
                        'sending' => 'Envoi en cours',
                        'sent' => 'Envoyé',
                        'failed' => 'Échec',
                    ]),

                Tables\Filters\Filter::make('sent')
                    ->label('Envoyées uniquement')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'sent')),

                Tables\Filters\Filter::make('mass')
                    ->label('Envois en masse uniquement')
                    ->query(fn (Builder $query): Builder => $query->where('send_type', 'mass')),
            ])
            ->actions([
                Tables\Actions\Action::make('send')
                    ->label('Envoyer maintenant')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Confirmer l\'envoi')
                    ->modalDescription(fn (PushNotification $record) =>
                        $record->isMass()
                            ? 'Voulez-vous vraiment envoyer cette notification à TOUS les utilisateurs ?'
                            : "Voulez-vous envoyer cette notification à {$record->recipient_name} ?"
                    )
                    ->modalSubmitActionLabel('Oui, envoyer')
                    ->action(function (PushNotification $record) {
                        // Déterminer les destinataires
                        if ($record->isMass()) {
                            // Envoi en masse : tous les utilisateurs
                            $users = User::all();
                        } else {
                            // Envoi individuel : un seul utilisateur
                            $users = User::where('id', $record->user_id)->get();
                        }

                        $recipientsCount = $users->count();
                        $sentCount = 0;
                        $failedCount = 0;

                        // Créer une UserNotification pour chaque destinataire
                        foreach ($users as $user) {
                            try {
                                UserNotification::create([
                                    'user_id' => $user->id,
                                    'push_notification_id' => $record->id,
                                    'title' => $record->title,
                                    'content' => $record->content,
                                    'data' => $record->data,
                                    'type' => $record->data['type'] ?? 'general',
                                    'is_read' => false,
                                ]);
                                $sentCount++;
                            } catch (\Exception $e) {
                                $failedCount++;
                            }
                        }

                        // Mettre à jour le statut de la push notification
                        $record->update([
                            'status' => 'sent',
                            'sent_at' => now(),
                            'recipients_count' => $recipientsCount,
                            'sent_count' => $sentCount,
                            'failed_count' => $failedCount,
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Notification envoyée')
                            ->body("La notification a été envoyée à {$sentCount} destinataire(s) sur {$recipientsCount}")
                            ->send();
                    })
                    ->visible(fn (PushNotification $record) => !$record->isSent()),

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListPushNotifications::route('/'),
            'create' => Pages\CreatePushNotification::route('/create'),
            'edit' => Pages\EditPushNotification::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'draft')->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
