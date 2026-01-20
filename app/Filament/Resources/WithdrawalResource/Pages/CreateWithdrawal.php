<?php

namespace App\Filament\Resources\WithdrawalResource\Pages;

use App\Filament\Resources\WithdrawalResource;
use App\Models\Withdrawal;
use Filament\Resources\Pages\CreateRecord;

class CreateWithdrawal extends CreateRecord
{
    protected static string $resource = WithdrawalResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Générer une référence unique
        $data['reference'] = Withdrawal::generateReference();

        // Calculer les frais et le montant net
        $data['fees'] = Withdrawal::calculateFees($data['amount'], $data['payment_method']);
        $data['net_amount'] = $data['amount'] - $data['fees'];

        return $data;
    }
}
