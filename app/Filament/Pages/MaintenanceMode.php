<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class MaintenanceMode extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Mode Maintenance';

    protected static ?string $title = 'Mode Maintenance';

    protected static string $view = 'filament.pages.maintenance-mode';

    protected static ?int $navigationSort = 101;

    protected static ?string $navigationGroup = 'Paramètres';

    public ?array $data = [];

    public function mount(): void
    {
        $this->loadMaintenanceStatus();
    }

    protected function loadMaintenanceStatus(): void
    {
        $maintenanceFile = storage_path('framework/down');
        $isDown = File::exists($maintenanceFile);

        $secret = '';
        $message = '';
        $retry = 60;
        $refresh = 60;
        $status = 503;

        if ($isDown) {
            $content = json_decode(File::get($maintenanceFile), true);
            $secret = $content['secret'] ?? '';
            $message = $content['message'] ?? '';
            $retry = $content['retry'] ?? 60;
            $refresh = $content['refresh'] ?? 60;
            $status = $content['status'] ?? 503;
        }

        $this->data = [
            'is_maintenance' => $isDown,
            'secret' => $secret,
            'message' => $message,
            'retry_after' => $retry,
            'refresh' => $refresh,
            'status_code' => $status,
        ];

        $this->form->fill($this->data);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('État du mode maintenance')
                    ->description('Activez le mode maintenance pour bloquer l\'accès au site pendant les mises à jour')
                    ->schema([
                        Toggle::make('is_maintenance')
                            ->label('Mode maintenance actif')
                            ->inline(false)
                            ->reactive()
                            ->helperText('Lorsque activé, seuls les utilisateurs avec le secret peuvent accéder au site'),

                        TextInput::make('secret')
                            ->label('Secret d\'accès')
                            ->required()
                            ->default(fn () => bin2hex(random_bytes(16)))
                            ->helperText('Les utilisateurs avec ce secret peuvent accéder au site. URL: /?secret=VOTRE_SECRET')
                            ->visible(fn ($get) => $get('is_maintenance')),

                        Textarea::make('message')
                            ->label('Message de maintenance')
                            ->rows(3)
                            ->default('Le site est actuellement en maintenance. Nous reviendrons bientôt!')
                            ->helperText('Message affiché aux visiteurs')
                            ->visible(fn ($get) => $get('is_maintenance')),
                    ])->columns(1),

                Section::make('Paramètres avancés')
                    ->schema([
                        TextInput::make('retry_after')
                            ->label('Retry-After (secondes)')
                            ->numeric()
                            ->default(60)
                            ->helperText('En-tête HTTP Retry-After'),

                        TextInput::make('refresh')
                            ->label('Refresh (secondes)')
                            ->numeric()
                            ->default(60)
                            ->helperText('Actualisation automatique de la page'),

                        TextInput::make('status_code')
                            ->label('Code HTTP')
                            ->numeric()
                            ->default(503)
                            ->helperText('Code de statut HTTP (503 = Service Unavailable)'),
                    ])
                    ->columns(3)
                    ->collapsible()
                    ->visible(fn ($get) => $get('is_maintenance')),

                Section::make('Information')
                    ->schema([
                        \Filament\Forms\Components\Placeholder::make('info')
                            ->content('**Accès pendant la maintenance:**
- URL avec secret: `https://votre-site.com?secret=VOTRE_SECRET`
- Les utilisateurs admin peuvent toujours accéder à /admin

**Commandes artisan équivalentes:**
- Activer: `php artisan down --secret="SECRET"`
- Désactiver: `php artisan up`'),
                    ])
                    ->collapsible(),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            \Filament\Actions\Action::make('save')
                ->label('Appliquer')
                ->icon('heroicon-o-check')
                ->submit('save'),
        ];
    }

    protected function hasFullWidthFormActions(): bool
    {
        return false;
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();

            if ($data['is_maintenance']) {
                // Activer le mode maintenance
                $options = [
                    '--secret' => $data['secret'],
                    '--render' => 'errors::503',
                    '--retry' => $data['retry_after'],
                    '--refresh' => $data['refresh'],
                    '--status' => $data['status_code'],
                ];

                if (!empty($data['message'])) {
                    // On sauvegarde le message dans un fichier séparé car artisan down ne supporte pas --message directement
                    File::put(storage_path('framework/maintenance_message.txt'), $data['message']);
                }

                Artisan::call('down', $options);

                Notification::make()
                    ->warning()
                    ->title('Mode maintenance activé')
                    ->body('Le site est maintenant en mode maintenance. URL d\'accès: /?secret=' . $data['secret'])
                    ->persistent()
                    ->send();
            } else {
                // Désactiver le mode maintenance
                Artisan::call('up');

                Notification::make()
                    ->success()
                    ->title('Mode maintenance désactivé')
                    ->body('Le site est maintenant accessible à tous.')
                    ->send();
            }

            $this->loadMaintenanceStatus();
        } catch (Halt $exception) {
            return;
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Erreur')
                ->body($e->getMessage())
                ->send();
        }
    }
}
