<?php

namespace App\Filament\Resources\WithdrawalResource\Pages;

use App\Filament\Resources\WithdrawalResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWithdrawal extends EditRecord
{
    protected static string $resource = WithdrawalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Recalculer les frais et le montant net si le montant ou la méthode change
        $data['fees'] = Withdrawal::calculateFees($data['amount'], $data['payment_method']);
        $data['net_amount'] = $data['amount'] - $data['fees'];

        return $data;
    }
}
