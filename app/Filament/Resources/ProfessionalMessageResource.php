<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProfessionalMessageResource\Pages;
use App\Filament\Resources\ProfessionalMessageResource\RelationManagers;
use App\Models\ProfessionalMessage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProfessionalMessageResource extends Resource
{
    protected static ?string $model = ProfessionalMessage::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static ?string $navigationLabel = 'Messages des Utilisateurs';

    protected static ?string $modelLabel = 'Message Utilisateur';

    protected static ?string $pluralModelLabel = 'Messages des Utilisateurs';

    protected static ?string $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informations du message')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Utilisateur')
                            ->relationship('user', 'name')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\TextInput::make('message_type_label')
                            ->label('Type de message')
                            ->disabled()
                            ->dehydrated(false)
                            ->default(fn ($record) => $record?->message_type_label),

                        Forms\Components\TextInput::make('subject')
                            ->label('Objet')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\TextInput::make('title')
                            ->label('Titre')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Textarea::make('content')
                            ->label('Contenu')
                            ->disabled()
                            ->dehydrated(false)
                            ->rows(6)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Réponse de l\'admin')
                    ->schema([
                        Forms\Components\Textarea::make('admin_reply')
                            ->label('Votre réponse')
                            ->rows(5)
                            ->placeholder('Rédigez votre réponse ici...')
                            ->helperText('Cette réponse sera visible par l\'utilisateur dans son interface')
                            ->columnSpanFull(),

                        Forms\Components\Select::make('status')
                            ->label('Statut')
                            ->options([
                                'pending' => 'En attente',
                                'read' => 'Lu',
                                'replied' => 'Répondu',
                                'closed' => 'Fermé',
                            ])
                            ->required()
                            ->default('pending'),
                    ])
                    ->columns(1),

                Forms\Components\Section::make('Pièces jointes')
                    ->schema([
                        Forms\Components\Placeholder::make('attachments_list')
                            ->label('Fichiers joints')
                            ->content(function ($record) {
                                if (!$record || !$record->attachments) {
                                    return 'Aucune pièce jointe';
                                }
                                $html = '<div class="space-y-2">';
                                foreach ($record->attachments as $attachment) {
                                    $html .= '<a href="' . ($attachment['url'] ?? '#') . '" target="_blank" class="text-blue-600 hover:underline block">';
                                    $html .= '📎 ' . ($attachment['name'] ?? 'Fichier');
                                    $html .= '</a>';
                                }
                                $html .= '</div>';
                                return new \Illuminate\Support\HtmlString($html);
                            }),
                    ])
                    ->visible(fn ($record) => $record && $record->attachments),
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

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Utilisateur')
                    ->sortable()
                    ->searchable()
                    ->icon('heroicon-o-user')
                    ->copyable(),

                Tables\Columns\BadgeColumn::make('message_type_label')
                    ->label('Type')
                    ->colors([
                        'warning' => 'withdrawal_request',
                        'info' => 'campaign_approval',
                        'danger' => 'technical_support',
                        'secondary' => 'general_inquiry',
                        'danger' => 'complaint',
                    ]),

                Tables\Columns\TextColumn::make('subject')
                    ->label('Objet')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->subject),

                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->limit(30)
                    ->toggleable()
                    ->tooltip(fn ($record) => $record->title),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Statut')
                    ->formatStateUsing(fn ($record) => $record->status_label)
                    ->colors([
                        'warning' => 'pending',
                        'info' => 'read',
                        'success' => 'replied',
                        'secondary' => 'closed',
                    ])
                    ->sortable(),

                Tables\Columns\IconColumn::make('attachments')
                    ->label('📎')
                    ->boolean()
                    ->trueIcon('heroicon-o-paper-clip')
                    ->falseIcon('')
                    ->getStateUsing(fn ($record) => $record->attachments && count($record->attachments) > 0)
                    ->tooltip(fn ($record) => $record->attachments ? count($record->attachments) . ' pièce(s) jointe(s)' : ''),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Reçu le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at->format('d/m/Y H:i:s')),

                Tables\Columns\TextColumn::make('replied_at')
                    ->label('Répondu le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('message_type')
                    ->label('Type de message')
                    ->options([
                        'withdrawal_request' => 'Demande de retrait',
                        'campaign_approval' => 'Demande d\'approbation',
                        'technical_support' => 'Support technique',
                        'general_inquiry' => 'Question générale',
                        'complaint' => 'Réclamation',
                        'other' => 'Autre',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'pending' => 'En attente',
                        'read' => 'Lu',
                        'replied' => 'Répondu',
                        'closed' => 'Fermé',
                    ]),

                Tables\Filters\Filter::make('pending')
                    ->label('En attente uniquement')
                    ->query(fn (Builder $query) => $query->where('status', 'pending')),

                Tables\Filters\Filter::make('with_attachments')
                    ->label('Avec pièces jointes')
                    ->query(fn (Builder $query) => $query->whereNotNull('attachments')),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_read')
                    ->label('Marquer comme lu')
                    ->icon('heroicon-o-check')
                    ->color('info')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->action(function ($record) {
                        $record->markAsRead();
                        Notification::make()
                            ->success()
                            ->title('Message marqué comme lu')
                            ->send();
                    }),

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
            'index' => Pages\ListProfessionalMessages::route('/'),
            'view' => Pages\ViewProfessionalMessage::route('/{record}'),
            'edit' => Pages\EditProfessionalMessage::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false; // Les admins ne créent pas de messages, ils les reçoivent
    }
}
