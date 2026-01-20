<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrivacyPolicyResource\Pages;
use App\Models\PrivacyPolicy;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PrivacyPolicyResource extends Resource
{
    protected static ?string $model = PrivacyPolicy::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Politiques & CGU';

    protected static ?string $modelLabel = 'Politique';

    protected static ?string $pluralModelLabel = 'Politiques & CGU';

    protected static ?int $navigationSort = 102;

    protected static ?string $navigationGroup = 'Paramètres';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Type de document')
                            ->options([
                                'privacy' => 'Politique de confidentialité',
                                'terms' => 'Conditions d\'utilisation',
                                'cgu' => 'CGU (Conditions Générales)',
                                'cookies' => 'Politique de cookies',
                            ])
                            ->required()
                            ->reactive(),

                        Forms\Components\TextInput::make('title')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255)
                            ->default(fn ($get) => match($get('type')) {
                                'privacy' => 'Politique de confidentialité',
                                'terms' => 'Conditions d\'utilisation',
                                'cgu' => 'Conditions Générales d\'Utilisation',
                                'cookies' => 'Politique de cookies',
                                default => ''
                            }),

                        Forms\Components\TextInput::make('version')
                            ->label('Version')
                            ->required()
                            ->default('1.0')
                            ->helperText('Ex: 1.0, 1.1, 2.0'),

                        Forms\Components\DateTimePicker::make('effective_date')
                            ->label('Date d\'effet')
                            ->default(now())
                            ->required()
                            ->helperText('Date à partir de laquelle cette version est en vigueur'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Document actif')
                            ->default(true)
                            ->helperText('Seul un document actif par type sera affiché publiquement')
                            ->inline(false),
                    ])->columns(2),

                Forms\Components\Section::make('Contenu')
                    ->schema([
                        Forms\Components\RichEditor::make('content')
                            ->label('Contenu du document')
                            ->required()
                            ->columnSpanFull()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'strike',
                                'link',
                                'heading',
                                'bulletList',
                                'orderedList',
                                'blockquote',
                                'codeBlock',
                                'h2',
                                'h3',
                            ])
                            ->default(fn ($get) => self::getDefaultContent($get('type'))),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'privacy' => 'info',
                        'terms' => 'warning',
                        'cgu' => 'success',
                        'cookies' => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'privacy' => 'Confidentialité',
                        'terms' => 'Conditions',
                        'cgu' => 'CGU',
                        'cookies' => 'Cookies',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('version')
                    ->label('Version')
                    ->badge()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean()
                    ->sortable(),

                Tables\Columns\TextColumn::make('effective_date')
                    ->label('Date d\'effet')
                    ->dateTime('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Mis à jour')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Type')
                    ->options([
                        'privacy' => 'Confidentialité',
                        'terms' => 'Conditions',
                        'cgu' => 'CGU',
                        'cookies' => 'Cookies',
                    ]),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Actif'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('type', 'asc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPrivacyPolicies::route('/'),
            'create' => Pages\CreatePrivacyPolicy::route('/create'),
            'edit' => Pages\EditPrivacyPolicy::route('/{record}/edit'),
            'view' => Pages\ViewPrivacyPolicy::route('/{record}'),
        ];
    }

    protected static function getDefaultContent(?string $type): string
    {
        return match($type) {
            'privacy' => '<h2>1. Collecte des données</h2>
<p>Nous collectons les informations suivantes :</p>
<ul>
    <li>Nom et prénom</li>
    <li>Adresse email</li>
    <li>Numéro de téléphone</li>
</ul>

<h2>2. Utilisation des données</h2>
<p>Vos données sont utilisées pour :</p>
<ul>
    <li>Gérer votre compte</li>
    <li>Vous envoyer des notifications</li>
    <li>Améliorer nos services</li>
</ul>

<h2>3. Protection des données</h2>
<p>Nous prenons des mesures de sécurité appropriées pour protéger vos données personnelles.</p>

<h2>4. Vos droits</h2>
<p>Vous avez le droit d\'accéder, de modifier ou de supprimer vos données personnelles.</p>',

            'terms' => '<h2>1. Acceptation des conditions</h2>
<p>En utilisant notre service, vous acceptez les présentes conditions d\'utilisation.</p>

<h2>2. Utilisation du service</h2>
<p>Vous vous engagez à utiliser le service de manière légale et appropriée.</p>

<h2>3. Compte utilisateur</h2>
<p>Vous êtes responsable de la confidentialité de votre compte et de votre mot de passe.</p>

<h2>4. Limitation de responsabilité</h2>
<p>Nous ne sommes pas responsables des dommages indirects résultant de l\'utilisation du service.</p>',

            'cgu' => '<h2>Article 1 - Objet</h2>
<p>Les présentes CGU ont pour objet de définir les conditions d\'utilisation de la plateforme.</p>

<h2>Article 2 - Accès au service</h2>
<p>Le service est accessible à toute personne disposant d\'un accès Internet.</p>

<h2>Article 3 - Obligations de l\'utilisateur</h2>
<p>L\'utilisateur s\'engage à :</p>
<ul>
    <li>Fournir des informations exactes</li>
    <li>Respecter les droits de propriété intellectuelle</li>
    <li>Ne pas porter atteinte à l\'ordre public</li>
</ul>

<h2>Article 4 - Modification des CGU</h2>
<p>Nous nous réservons le droit de modifier les présentes CGU à tout moment.</p>',

            'cookies' => '<h2>1. Qu\'est-ce qu\'un cookie ?</h2>
<p>Un cookie est un petit fichier texte stocké sur votre appareil lors de votre visite sur notre site.</p>

<h2>2. Types de cookies utilisés</h2>
<ul>
    <li><strong>Cookies essentiels :</strong> Nécessaires au fonctionnement du site</li>
    <li><strong>Cookies analytiques :</strong> Pour comprendre comment vous utilisez le site</li>
    <li><strong>Cookies de préférence :</strong> Pour mémoriser vos choix</li>
</ul>

<h2>3. Gestion des cookies</h2>
<p>Vous pouvez gérer vos préférences de cookies dans les paramètres de votre navigateur.</p>',

            default => '<p>Veuillez renseigner le contenu de ce document.</p>'
        };
    }
}
