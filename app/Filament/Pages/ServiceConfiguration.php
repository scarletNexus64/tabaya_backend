<?php

namespace App\Filament\Pages;

use App\Models\ServiceConfiguration as ServiceConfigModel;
use App\Services\Notifications\NexahService;
use App\Services\Notifications\WhatsAppService;
use App\Services\Payment\FreeMoPayService;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;

class ServiceConfiguration extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Configuration Services';

    protected static ?string $title = 'Configuration des Services API';

    protected static string $view = 'filament.pages.service-configuration';

    protected static ?int $navigationSort = 100;

    protected static ?string $navigationGroup = 'Paramètres';

    public ?array $whatsappData = [];
    public ?array $nexahData = [];
    public ?array $freemopayData = [];
    public ?array $paypalData = [];

    public function mount(): void
    {
        $this->loadConfigurations();
    }

    protected function loadConfigurations(): void
    {
        // WhatsApp
        $whatsappConfig = ServiceConfigModel::getWhatsAppConfig();
        $this->whatsappData = [
            'is_active' => $whatsappConfig?->is_active ?? false,
            'whatsapp_api_token' => $whatsappConfig?->whatsapp_api_token ?? '',
            'whatsapp_phone_number_id' => $whatsappConfig?->whatsapp_phone_number_id ?? '',
            'whatsapp_api_version' => $whatsappConfig?->whatsapp_api_version ?? 'v21.0',
            'whatsapp_template_name' => $whatsappConfig?->whatsapp_template_name ?? '',
            'whatsapp_language' => $whatsappConfig?->whatsapp_language ?? 'fr',
        ];

        // Nexah SMS
        $nexahConfig = ServiceConfigModel::getNexahConfig();
        $this->nexahData = [
            'is_active' => $nexahConfig?->is_active ?? false,
            'nexah_base_url' => $nexahConfig?->nexah_base_url ?? '',
            'nexah_send_endpoint' => $nexahConfig?->nexah_send_endpoint ?? '/sms/1/text/single',
            'nexah_credits_endpoint' => $nexahConfig?->nexah_credits_endpoint ?? '/account/1/balance',
            'nexah_user' => $nexahConfig?->nexah_user ?? '',
            'nexah_password' => $nexahConfig?->nexah_password ?? '',
            'nexah_sender_id' => $nexahConfig?->nexah_sender_id ?? '',
        ];

        // FreeMoPay
        $freemopayConfig = ServiceConfigModel::getFreeMoPayConfig();
        $this->freemopayData = [
            'is_active' => $freemopayConfig?->is_active ?? false,
            'freemopay_base_url' => $freemopayConfig?->freemopay_base_url ?? 'https://api-v2.freemopay.com',
            'freemopay_app_key' => $freemopayConfig?->freemopay_app_key ?? '',
            'freemopay_secret_key' => $freemopayConfig?->freemopay_secret_key ?? '',
            'freemopay_callback_url' => $freemopayConfig?->freemopay_callback_url ?? '',
            'freemopay_init_payment_timeout' => $freemopayConfig?->freemopay_init_payment_timeout ?? 5,
            'freemopay_status_check_timeout' => $freemopayConfig?->freemopay_status_check_timeout ?? 5,
            'freemopay_token_timeout' => $freemopayConfig?->freemopay_token_timeout ?? 10,
            'freemopay_token_cache_duration' => $freemopayConfig?->freemopay_token_cache_duration ?? 3000,
            'freemopay_max_retries' => $freemopayConfig?->freemopay_max_retries ?? 2,
            'freemopay_retry_delay' => $freemopayConfig?->freemopay_retry_delay ?? 0.5,
        ];

        // PayPal
        $paypalConfig = ServiceConfigModel::getConfig('paypal');
        $this->paypalData = [
            'is_active' => $paypalConfig?->is_active ?? false,
            'paypal_mode' => $paypalConfig?->paypal_mode ?? 'sandbox',
            'paypal_client_id' => $paypalConfig?->paypal_client_id ?? '',
            'paypal_client_secret' => $paypalConfig?->paypal_client_secret ?? '',
            'paypal_webhook_id' => $paypalConfig?->paypal_webhook_id ?? '',
        ];
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('Services')
                    ->tabs([
                        // WhatsApp Tab
                        Tabs\Tab::make('WhatsApp')
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->schema([
                                Toggle::make('whatsappData.is_active')
                                    ->label('Service actif')
                                    ->inline(false),

                                Section::make('Configuration WhatsApp Business API')
                                    ->schema([
                                        TextInput::make('whatsappData.whatsapp_api_token')
                                            ->label('API Token')
                                            ->required(fn ($get) => $get('whatsappData.is_active'))
                                            ->password()
                                            ->revealable()
                                            ->helperText('Token d\'accès depuis Meta Business Suite'),

                                        TextInput::make('whatsappData.whatsapp_phone_number_id')
                                            ->label('Phone Number ID')
                                            ->required(fn ($get) => $get('whatsappData.is_active'))
                                            ->helperText('ID du numéro de téléphone WhatsApp Business'),

                                        TextInput::make('whatsappData.whatsapp_api_version')
                                            ->label('Version API')
                                            ->required(fn ($get) => $get('whatsappData.is_active'))
                                            ->default('v21.0')
                                            ->helperText('Ex: v21.0'),

                                        TextInput::make('whatsappData.whatsapp_template_name')
                                            ->label('Nom du template')
                                            ->required(fn ($get) => $get('whatsappData.is_active'))
                                            ->helperText('Nom du template approuvé dans WhatsApp Business Manager'),

                                        TextInput::make('whatsappData.whatsapp_language')
                                            ->label('Langue du template')
                                            ->required(fn ($get) => $get('whatsappData.is_active'))
                                            ->default('fr')
                                            ->helperText('Ex: fr, en, fr_FR, en_US'),
                                    ])->columns(2),

                                Section::make()
                                    ->schema([
                                        \Filament\Forms\Components\Actions::make([
                                            \Filament\Forms\Components\Actions\Action::make('save_whatsapp')
                                                ->label('Enregistrer WhatsApp')
                                                ->icon('heroicon-o-check')
                                                ->color('success')
                                                ->action('saveWhatsApp'),
                                        ]),
                                    ]),
                            ]),

                        // Nexah SMS Tab
                        Tabs\Tab::make('Nexah SMS')
                            ->icon('heroicon-o-envelope')
                            ->schema([
                                Toggle::make('nexahData.is_active')
                                    ->label('Service actif')
                                    ->inline(false),

                                Section::make('Configuration Nexah SMS')
                                    ->schema([
                                        TextInput::make('nexahData.nexah_base_url')
                                            ->label('URL de base')
                                            ->required(fn ($get) => $get('nexahData.is_active'))
                                            ->url()
                                            ->placeholder('https://api.nexah.net')
                                            ->helperText('URL de base de l\'API Nexah'),

                                        TextInput::make('nexahData.nexah_send_endpoint')
                                            ->label('Endpoint d\'envoi')
                                            ->required(fn ($get) => $get('nexahData.is_active'))
                                            ->default('/sms/1/text/single'),

                                        TextInput::make('nexahData.nexah_credits_endpoint')
                                            ->label('Endpoint crédits')
                                            ->required(fn ($get) => $get('nexahData.is_active'))
                                            ->default('/account/1/balance'),

                                        TextInput::make('nexahData.nexah_user')
                                            ->label('Utilisateur')
                                            ->required(fn ($get) => $get('nexahData.is_active')),

                                        TextInput::make('nexahData.nexah_password')
                                            ->label('Mot de passe')
                                            ->required(fn ($get) => $get('nexahData.is_active'))
                                            ->password()
                                            ->revealable(),

                                        TextInput::make('nexahData.nexah_sender_id')
                                            ->label('Sender ID')
                                            ->required(fn ($get) => $get('nexahData.is_active'))
                                            ->maxLength(11)
                                            ->helperText('Nom de l\'expéditeur (max 11 caractères)'),
                                    ])->columns(2),

                                Section::make()
                                    ->schema([
                                        \Filament\Forms\Components\Actions::make([
                                            \Filament\Forms\Components\Actions\Action::make('save_nexah')
                                                ->label('Enregistrer Nexah SMS')
                                                ->icon('heroicon-o-check')
                                                ->color('success')
                                                ->action('saveNexah'),
                                        ]),
                                    ]),
                            ]),

                        // FreeMoPay Tab
                        Tabs\Tab::make('FreeMoPay')
                            ->icon('heroicon-o-currency-dollar')
                            ->schema([
                                Toggle::make('freemopayData.is_active')
                                    ->label('Service actif')
                                    ->inline(false),

                                Section::make('Configuration FreeMoPay')
                                    ->schema([
                                        TextInput::make('freemopayData.freemopay_base_url')
                                            ->label('URL de base')
                                            ->required(fn ($get) => $get('freemopayData.is_active'))
                                            ->url()
                                            ->default('https://api-v2.freemopay.com'),

                                        TextInput::make('freemopayData.freemopay_app_key')
                                            ->label('App Key')
                                            ->required(fn ($get) => $get('freemopayData.is_active'))
                                            ->password()
                                            ->revealable(),

                                        TextInput::make('freemopayData.freemopay_secret_key')
                                            ->label('Secret Key')
                                            ->required(fn ($get) => $get('freemopayData.is_active'))
                                            ->password()
                                            ->revealable(),

                                        TextInput::make('freemopayData.freemopay_callback_url')
                                            ->label('Callback URL')
                                            ->required(fn ($get) => $get('freemopayData.is_active'))
                                            ->url()
                                            ->helperText('URL publique pour recevoir les notifications (HTTPS en production)'),
                                    ])->columns(2),

                                Section::make('Paramètres avancés')
                                    ->schema([
                                        TextInput::make('freemopayData.freemopay_init_payment_timeout')
                                            ->label('Timeout init paiement (s)')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(30)
                                            ->default(5),

                                        TextInput::make('freemopayData.freemopay_status_check_timeout')
                                            ->label('Timeout vérif statut (s)')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(90)
                                            ->default(5),

                                        TextInput::make('freemopayData.freemopay_token_timeout')
                                            ->label('Timeout token (s)')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(30)
                                            ->default(10),

                                        TextInput::make('freemopayData.freemopay_token_cache_duration')
                                            ->label('Durée cache token (s)')
                                            ->numeric()
                                            ->minValue(60)
                                            ->maxValue(3600)
                                            ->default(3000)
                                            ->helperText('3000s = 50 min (token expire à 60 min)'),

                                        TextInput::make('freemopayData.freemopay_max_retries')
                                            ->label('Nombre de tentatives')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(5)
                                            ->default(2),

                                        TextInput::make('freemopayData.freemopay_retry_delay')
                                            ->label('Délai entre tentatives (s)')
                                            ->numeric()
                                            ->step(0.1)
                                            ->minValue(0)
                                            ->maxValue(5)
                                            ->default(0.5),
                                    ])->columns(3)->collapsible(),

                                Section::make()
                                    ->schema([
                                        \Filament\Forms\Components\Actions::make([
                                            \Filament\Forms\Components\Actions\Action::make('save_freemopay')
                                                ->label('Enregistrer FreeMoPay')
                                                ->icon('heroicon-o-check')
                                                ->color('success')
                                                ->action('saveFreeMoPay'),
                                        ]),
                                    ]),
                            ]),

                        // PayPal Tab
                        Tabs\Tab::make('PayPal')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Toggle::make('paypalData.is_active')
                                    ->label('Service actif')
                                    ->inline(false),

                                Section::make('Configuration PayPal')
                                    ->schema([
                                        \Filament\Forms\Components\Select::make('paypalData.paypal_mode')
                                            ->label('Mode')
                                            ->options([
                                                'sandbox' => 'Sandbox (Test)',
                                                'live' => 'Live (Production)',
                                            ])
                                            ->required(fn ($get) => $get('paypalData.is_active'))
                                            ->default('sandbox')
                                            ->reactive()
                                            ->helperText('Utilisez Sandbox pour les tests'),

                                        TextInput::make('paypalData.paypal_client_id')
                                            ->label('Client ID')
                                            ->required(fn ($get) => $get('paypalData.is_active'))
                                            ->password()
                                            ->revealable()
                                            ->helperText('Client ID depuis votre compte PayPal Developer'),

                                        TextInput::make('paypalData.paypal_client_secret')
                                            ->label('Client Secret')
                                            ->required(fn ($get) => $get('paypalData.is_active'))
                                            ->password()
                                            ->revealable()
                                            ->helperText('Secret depuis votre compte PayPal Developer'),

                                        TextInput::make('paypalData.paypal_webhook_id')
                                            ->label('Webhook ID (optionnel)')
                                            ->helperText('ID du webhook PayPal pour recevoir les notifications'),
                                    ])->columns(2),

                                Section::make('Information')
                                    ->schema([
                                        \Filament\Forms\Components\Placeholder::make('paypal_info')
                                            ->content('**Sandbox:** https://developer.paypal.com/dashboard/applications/sandbox
**Live:** https://developer.paypal.com/dashboard/applications/live

Pour configurer PayPal:
1. Créez une application sur PayPal Developer
2. Copiez le Client ID et Secret
3. Configurez le webhook si nécessaire'),
                                    ])
                                    ->collapsible(),

                                Section::make()
                                    ->schema([
                                        \Filament\Forms\Components\Actions::make([
                                            \Filament\Forms\Components\Actions\Action::make('save_paypal')
                                                ->label('Enregistrer PayPal')
                                                ->icon('heroicon-o-check')
                                                ->color('success')
                                                ->action('savePayPal'),
                                        ]),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull()
                    ->persistTabInQueryString(),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            \Filament\Actions\Action::make('test_whatsapp')
                ->label('Tester WhatsApp')
                ->color('info')
                ->icon('heroicon-o-check-circle')
                ->action('testWhatsApp'),

            \Filament\Actions\Action::make('test_nexah')
                ->label('Tester Nexah')
                ->color('info')
                ->icon('heroicon-o-check-circle')
                ->action('testNexah'),

            \Filament\Actions\Action::make('test_freemopay')
                ->label('Tester FreeMoPay')
                ->color('info')
                ->icon('heroicon-o-check-circle')
                ->action('testFreeMoPay'),
        ];
    }

    protected function hasFullWidthFormActions(): bool
    {
        return false;
    }

    public function saveWhatsApp(): void
    {
        try {
            $data = $this->form->getState();

            ServiceConfigModel::updateOrCreate(
                ['service_type' => 'whatsapp'],
                $data['whatsappData']
            );

            ServiceConfigModel::clearCache();

            Notification::make()
                ->success()
                ->title('Configuration WhatsApp enregistrée')
                ->body('La configuration WhatsApp a été enregistrée avec succès.')
                ->send();

            $this->loadConfigurations();
        } catch (Halt $exception) {
            return;
        }
    }

    public function saveNexah(): void
    {
        try {
            $data = $this->form->getState();

            ServiceConfigModel::updateOrCreate(
                ['service_type' => 'nexah_sms'],
                $data['nexahData']
            );

            ServiceConfigModel::clearCache();

            Notification::make()
                ->success()
                ->title('Configuration Nexah SMS enregistrée')
                ->body('La configuration Nexah SMS a été enregistrée avec succès.')
                ->send();

            $this->loadConfigurations();
        } catch (Halt $exception) {
            return;
        }
    }

    public function saveFreeMoPay(): void
    {
        try {
            $data = $this->form->getState();

            ServiceConfigModel::updateOrCreate(
                ['service_type' => 'freemopay'],
                $data['freemopayData']
            );

            ServiceConfigModel::clearCache();

            Notification::make()
                ->success()
                ->title('Configuration FreeMoPay enregistrée')
                ->body('La configuration FreeMoPay a été enregistrée avec succès.')
                ->send();

            $this->loadConfigurations();
        } catch (Halt $exception) {
            return;
        }
    }

    public function savePayPal(): void
    {
        try {
            $data = $this->form->getState();

            ServiceConfigModel::updateOrCreate(
                ['service_type' => 'paypal'],
                $data['paypalData']
            );

            ServiceConfigModel::clearCache();

            Notification::make()
                ->success()
                ->title('Configuration PayPal enregistrée')
                ->body('La configuration PayPal a été enregistrée avec succès.')
                ->send();

            $this->loadConfigurations();
        } catch (Halt $exception) {
            return;
        }
    }


    public function testWhatsApp(): void
    {
        try {
            $service = new WhatsAppService();
            $result = $service->testConnection();

            if ($result['success']) {
                Notification::make()
                    ->success()
                    ->title('WhatsApp - Connexion réussie')
                    ->body($result['message'])
                    ->send();
            } else {
                Notification::make()
                    ->danger()
                    ->title('WhatsApp - Échec de connexion')
                    ->body($result['message'])
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Erreur WhatsApp')
                ->body($e->getMessage())
                ->send();
        }
    }

    public function testNexah(): void
    {
        try {
            $service = new NexahService();
            $result = $service->testConnection();

            if ($result['success']) {
                $credit = $result['credit'] ?? 'N/A';
                Notification::make()
                    ->success()
                    ->title('Nexah SMS - Connexion réussie')
                    ->body("Crédits disponibles: {$credit}")
                    ->send();
            } else {
                Notification::make()
                    ->danger()
                    ->title('Nexah SMS - Échec de connexion')
                    ->body($result['message'])
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Erreur Nexah')
                ->body($e->getMessage())
                ->send();
        }
    }

    public function testFreeMoPay(): void
    {
        try {
            $service = new FreeMoPayService();
            $result = $service->testConnection();

            if ($result['success']) {
                Notification::make()
                    ->success()
                    ->title('FreeMoPay - Connexion réussie')
                    ->body($result['message'])
                    ->send();
            } else {
                Notification::make()
                    ->danger()
                    ->title('FreeMoPay - Échec de connexion')
                    ->body($result['message'])
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Erreur FreeMoPay')
                ->body($e->getMessage())
                ->send();
        }
    }
}
