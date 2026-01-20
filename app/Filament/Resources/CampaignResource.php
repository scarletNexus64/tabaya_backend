<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CampaignResource\Pages;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Campagnes';

    protected static ?string $modelLabel = 'campagne';

    protected static ?string $pluralModelLabel = 'campagnes';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informations de la Campagne')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Porteur de Projet')
                            ->options(User::where('role', 'project_owner')->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('category_id')
                            ->label('Catégorie')
                            ->options(Category::pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\TextInput::make('title')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug($state))),
                        Forms\Components\TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->required()
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Objectifs Financiers')
                    ->schema([
                        Forms\Components\TextInput::make('goal_amount')
                            ->label('Objectif (FCFA)')
                            ->required()
                            ->numeric()
                            ->prefix('FCFA')
                            ->minValue(0),
                        Forms\Components\TextInput::make('current_amount')
                            ->label('Montant Actuel (FCFA)')
                            ->numeric()
                            ->prefix('FCFA')
                            ->default(0)
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Date de Début')
                            ->required(),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Date de Fin')
                            ->required()
                            ->after('start_date'),
                    ])->columns(2),

                Forms\Components\Section::make('Localisation')
                    ->schema([
                        Forms\Components\TextInput::make('location')
                            ->label('Localisation')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric(),
                        Forms\Components\TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric(),
                    ])->columns(3),

                Forms\Components\Section::make('Statut et Médias')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Statut')
                            ->options([
                                'draft' => 'Brouillon',
                                'pending' => 'En Attente',
                                'active' => 'Active',
                                'completed' => 'Terminée',
                                'suspended' => 'Suspendue',
                                'rejected' => 'Rejetée',
                            ])
                            ->required()
                            ->default('draft'),
                        Forms\Components\FileUpload::make('images')
                            ->label('Images')
                            ->image()
                            ->multiple()
                            ->maxFiles(5)
                            ->directory('campaigns'),
                        Forms\Components\FileUpload::make('documents')
                            ->label('Documents')
                            ->multiple()
                            ->maxFiles(10)
                            ->directory('campaigns/documents'),
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('Raison du Rejet')
                            ->maxLength(65535)
                            ->columnSpanFull()
                            ->visible(fn (Forms\Get $get) => $get('status') === 'rejected'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('images')
                    ->label('Image')
                    ->getStateUsing(fn ($record) => $record->images ? (is_array($record->images) ? ($record->images[0] ?? null) : $record->images) : null)
                    ->circular(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Porteur')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Catégorie')
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('goal_amount')
                    ->label('Objectif')
                    ->money('XOF')
                    ->sortable(),
                Tables\Columns\TextColumn::make('current_amount')
                    ->label('Collecté')
                    ->money('XOF')
                    ->sortable(),
                Tables\Columns\TextColumn::make('progress')
                    ->label('Progression')
                    ->getStateUsing(fn ($record) => $record->goal_amount > 0 ? round(($record->current_amount / $record->goal_amount) * 100, 1) : 0)
                    ->suffix('%')
                    ->color(fn ($state) => $state >= 100 ? 'success' : ($state >= 50 ? 'warning' : 'danger')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'pending' => 'warning',
                        'active' => 'success',
                        'completed' => 'info',
                        'suspended' => 'danger',
                        'rejected' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Brouillon',
                        'pending' => 'En Attente',
                        'active' => 'Active',
                        'completed' => 'Terminée',
                        'suspended' => 'Suspendue',
                        'rejected' => 'Rejetée',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('Fin')
                    ->date('d/m/Y')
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
                        'draft' => 'Brouillon',
                        'pending' => 'En Attente',
                        'active' => 'Active',
                        'completed' => 'Terminée',
                        'suspended' => 'Suspendue',
                        'rejected' => 'Rejetée',
                    ]),
                Tables\Filters\SelectFilter::make('category')
                    ->label('Catégorie')
                    ->relationship('category', 'name'),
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
            'index' => Pages\ListCampaigns::route('/'),
            'create' => Pages\CreateCampaign::route('/create'),
            'view' => Pages\ViewCampaign::route('/{record}'),
            'edit' => Pages\EditCampaign::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes();
    }
}
