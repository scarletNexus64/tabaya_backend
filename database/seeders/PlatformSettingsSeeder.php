<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Wallet settings
        PlatformSetting::updateOrCreate(
            ['key' => 'minimum_deposit_amount'],
            [
                'value' => '100',
                'type' => 'decimal',
                'group' => 'wallet',
                'description' => 'Montant minimum de dépôt wallet (XAF)'
            ]
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'minimum_withdrawal_amount'],
            [
                'value' => '500',
                'type' => 'decimal',
                'group' => 'wallet',
                'description' => 'Montant minimum de retrait wallet (XAF)'
            ]
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'deposit_commission_percentage'],
            [
                'value' => '2',
                'type' => 'decimal',
                'group' => 'wallet',
                'description' => 'Commission sur les dépôts wallet (%)'
            ]
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'withdrawal_commission_percentage'],
            [
                'value' => '1.5',
                'type' => 'decimal',
                'group' => 'wallet',
                'description' => 'Commission sur les retraits wallet (%)'
            ]
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'contribution_commission_percentage'],
            [
                'value' => '5',
                'type' => 'decimal',
                'group' => 'wallet',
                'description' => 'Commission sur les contributions (%)'
            ]
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'maximum_wallet_balance'],
            [
                'value' => '1000000',
                'type' => 'decimal',
                'group' => 'wallet',
                'description' => 'Solde maximum du wallet (XAF)'
            ]
        );

        // Payment settings
        PlatformSetting::updateOrCreate(
            ['key' => 'fcfa_to_usd_exchange_rate'],
            [
                'value' => '655',
                'type' => 'decimal',
                'group' => 'payment',
                'description' => 'Taux de change FCFA vers USD (1 USD = X FCFA). Utilisé pour les paiements PayPal.'
            ]
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'paypal_min_amount_usd'],
            [
                'value' => '1',
                'type' => 'decimal',
                'group' => 'payment',
                'description' => 'Montant minimum pour les paiements PayPal (USD)'
            ]
        );

        $this->command->info('Platform settings seeded successfully!');
    }
}
