<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Bannières';

    protected static ?string $modelLabel = 'Bannière';

    protected static ?string $pluralModelLabel = 'Bannières';

    protected static ?string $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Contenu de la bannière')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Titre (optionnel)')
                            ->maxLength(255)
                            ->placeholder('Titre de la bannière'),

                        Forms\Components\Textarea::make('text')
                            ->label('Texte')
                            ->required()
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Contenu du message de la bannière')
                            ->helperText('Maximum 500 caractères'),

                        Forms\Components\FileUpload::make('image')
                            ->label('Image')
                            ->image()
                            ->disk('public')
                            ->directory('banners')
                            ->maxSize(2048) // 2MB
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->helperText('Format: JPG, PNG. Taille max: 2MB'),
                    ])
                    ->columns(1),

                Forms\Components\Section::make('Type et style')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Type')
                            ->options([
                                'info' => 'Information',
                                'warning' => 'Avertissement',
                                'success' => 'Succès',
                                'danger' => 'Danger',
                                'promo' => 'Promotion',
                            ])
                            ->default('info')
                            ->required()
                            ->helperText('Détermine la couleur de la bannière'),

                        Forms\Components\Select::make('position')
                            ->label('Position')
                            ->options([
                                'top' => 'Haut de page',
                                'middle' => 'Milieu de page',
                                'bottom' => 'Bas de page',
                            ])
                            ->default('top')
                            ->required(),

                        Forms\Components\TextInput::make('order')
                            ->label('Ordre d\'affichage')
                            ->numeric()
                            ->default(0)
                            ->helperText('Plus le nombre est petit, plus la bannière sera affichée en premier'),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Lien (optionnel)')
                    ->schema([
                        Forms\Components\TextInput::make('link_url')
                            ->label('URL de redirection')
                            ->url()
                            ->placeholder('https://example.com')
                            ->helperText('URL vers laquelle rediriger quand l\'utilisateur clique'),

                        Forms\Components\TextInput::make('link_text')
                            ->label('Texte du bouton')
                            ->maxLength(50)
                            ->placeholder('En savoir plus')
                            ->helperText('Texte affiché sur le bouton de la bannière'),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Forms\Components\Section::make('Durée d\'affichage')
                    ->schema([
                        Forms\Components\DateTimePicker::make('start_date')
                            ->label('Date de début')
                            ->default(now())
                            ->helperText('La bannière sera affichée à partir de cette date')
                            ->seconds(false),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\DateTimePicker::make('end_date')
                                    ->label('Date de fin')
                                    ->helperText('Laisser vide pour une durée illimitée')
                                    ->seconds(false)
                                    ->afterOrEqual('start_date'),

                                Forms\Components\TextInput::make('duration_days')
                                    ->label('OU Durée (en jours)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->suffix('jours')
                                    ->helperText('Alternative à la date de fin')
                                    ->reactive()
                                    ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                                        if ($state && $get('start_date')) {
                                            $startDate = \Carbon\Carbon::parse($get('start_date'));
                                            $set('end_date', $startDate->copy()->addDays($state));
                                        }
                                    }),
                            ]),
                    ])
                    ->columns(1),

                Forms\Components\Section::make('Options')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Bannière active')
                            ->default(true)
                            ->helperText('Désactiver pour cacher temporairement la bannière'),

                        Forms\Components\Toggle::make('is_closable')
                            ->label('Peut être fermée par l\'utilisateur')
                            ->default(true)
                            ->helperText('Permettre aux utilisateurs de fermer la bannière'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Statistiques')
                    ->schema([
                        Forms\Components\Placeholder::make('status')
                            ->label('Statut actuel')
                            ->content(fn (?Banner $record) => $record?->status_label ?? 'Nouveau'),

                        Forms\Components\Placeholder::make('views_count')
                            ->label('Nombre de vues')
                            ->content(fn (?Banner $record) => number_format($record?->views_count ?? 0)),

                        Forms\Components\Placeholder::make('clicks_count')
                            ->label('Nombre de clics')
                            ->content(fn (?Banner $record) => number_format($record?->clicks_count ?? 0)),

                        Forms\Components\Placeholder::make('ctr')
                            ->label('Taux de clic (CTR)')
                            ->content(function (?Banner $record) {
                                if (!$record || $record->views_count === 0) {
                                    return '0%';
                                }
                                $ctr = ($record->clicks_count / $record->views_count) * 100;
                                return number_format($ctr, 2) . '%';
                            }),
                    ])
                    ->visible(fn (?Banner $record) => $record !== null)
                    ->columns(4),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Image')
                    ->circular()
                    ->defaultImageUrl(url('/images/placeholder-banner.png'))
                    ->size(50),

                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(30)
                    ->placeholder('(Sans titre)')
                    ->tooltip(fn (Banner $record) => $record->title),

                Tables\Columns\TextColumn::make('text')
                    ->label('Texte')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(fn (Banner $record) => $record->text),

                Tables\Columns\BadgeColumn::make('type')
                    ->label('Type')
                    ->formatStateUsing(fn (Banner $record): string => $record->type_label)
                    ->colors([
                        'info' => 'info',
                        'warning' => 'warning',
                        'success' => 'success',
                        'danger' => 'danger',
                        'primary' => 'promo',
                    ]),

                Tables\Columns\BadgeColumn::make('position')
                    ->label('Position')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'top' => 'Haut',
                        'middle' => 'Milieu',
                        'bottom' => 'Bas',
                        default => $state,
                    })
                    ->colors([
                        'primary' => 'top',
                        'success' => 'middle',
                        'warning' => 'bottom',
                    ]),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Statut')
                    ->formatStateUsing(fn (Banner $record): string => $record->status_label)
                    ->colors([
                        'success' => 'active',
                        'gray' => 'inactive',
                        'danger' => 'expired',
                        'warning' => 'scheduled',
                    ])
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy('is_active', $direction);
                    }),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('start_date')
                    ->label('Début')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('end_date')
                    ->label('Fin')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('∞'),

                Tables\Columns\TextColumn::make('views_count')
                    ->label('Vues')
                    ->numeric()
                    ->sortable()
                    ->toggleable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('clicks_count')
                    ->label('Clics')
                    ->numeric()
                    ->sortable()
                    ->toggleable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('order')
                    ->label('Ordre')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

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
            ->defaultSort('order')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Type')
                    ->options([
                        'info' => 'Information',
                        'warning' => 'Avertissement',
                        'success' => 'Succès',
                        'danger' => 'Danger',
                        'promo' => 'Promotion',
                    ]),

                Tables\Filters\SelectFilter::make('position')
                    ->label('Position')
                    ->options([
                        'top' => 'Haut',
                        'middle' => 'Milieu',
                        'bottom' => 'Bas',
                    ]),

                Tables\Filters\Filter::make('active')
                    ->label('Actives uniquement')
                    ->query(fn (Builder $query): Builder => $query->active()),

                Tables\Filters\Filter::make('expired')
                    ->label('Expirées')
                    ->query(fn (Builder $query): Builder => $query->expired()),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Activée')
                    ->placeholder('Toutes')
                    ->trueLabel('Oui')
                    ->falseLabel('Non'),
            ])
            ->actions([
                Tables\Actions\Action::make('toggle')
                    ->label(fn (Banner $record) => $record->is_active ? 'Désactiver' : 'Activer')
                    ->icon(fn (Banner $record) => $record->is_active ? 'heroicon-o-pause' : 'heroicon-o-play')
                    ->color(fn (Banner $record) => $record->is_active ? 'warning' : 'success')
                    ->action(fn (Banner $record) => $record->update(['is_active' => !$record->is_active]))
                    ->requiresConfirmation(),

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activer')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Désactiver')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),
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
            'index' => Pages\ListBanners::route('/'),
            'create' => Pages\CreateBanner::route('/create'),
            'edit' => Pages\EditBanner::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::active()->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }
}
