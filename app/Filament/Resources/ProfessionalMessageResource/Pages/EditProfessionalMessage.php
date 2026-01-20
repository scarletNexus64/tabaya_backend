<?php

namespace App\Filament\Resources\ProfessionalMessageResource\Pages;

use App\Filament\Resources\ProfessionalMessageResource;
use App\Models\UserNotification;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditProfessionalMessage extends EditRecord
{
    protected static string $resource = ProfessionalMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Action pour répondre ET envoyer une notification
            Actions\Action::make('reply_and_notify')
                ->label('Répondre et Notifier l\'utilisateur')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Envoyer la réponse à l\'utilisateur ?')
                ->modalDescription(fn () =>
                    'Ceci va envoyer une notification push à ' . $this->record->user->name .
                    ' avec votre réponse. L\'utilisateur la verra dans sa boîte de réception.'
                )
                ->modalSubmitActionLabel('Oui, envoyer')
                ->visible(fn () => !empty($this->data['admin_reply']))
                ->action(function () {
                    // Sauvegarder d'abord la réponse
                    $this->save();

                    // Créer une notification pour l'utilisateur
                    UserNotification::create([
                        'user_id' => $this->record->user_id,
                        'push_notification_id' => null,
                        'title' => 'Réponse à votre message : ' . $this->record->title,
                        'content' => $this->data['admin_reply'],
                        'data' => [
                            'type' => 'professional_message_reply',
                            'professional_message_id' => $this->record->id,
                            'message_type' => $this->record->message_type,
                        ],
                        'type' => 'professional_message_reply',
                        'is_read' => false,
                    ]);

                    // Notification Filament
                    Notification::make()
                        ->success()
                        ->title('Réponse envoyée')
                        ->body('La notification a été envoyée à ' . $this->record->user->name)
                        ->send();
                }),

            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Si on ajoute une réponse et qu'on passe le statut à "replied"
        if (!empty($data['admin_reply']) && $data['status'] === 'replied') {
            $data['replied_by'] = auth()->id();
            $data['replied_at'] = now();
        }

        return $data;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Message mis à jour')
            ->body('La réponse a été enregistrée et sera visible par l\'utilisateur');
    }
}
