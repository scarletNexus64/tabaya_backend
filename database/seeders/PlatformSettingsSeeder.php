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
            ['value' => '100', 'description' => 'Montant minimum de dépôt wallet (XAF)']
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'minimum_withdrawal_amount'],
            ['value' => '500', 'description' => 'Montant minimum de retrait wallet (XAF)']
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'deposit_commission_percentage'],
            ['value' => '2', 'description' => 'Commission sur les dépôts wallet (%)']
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'withdrawal_commission_percentage'],
            ['value' => '1.5', 'description' => 'Commission sur les retraits wallet (%)']
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'contribution_commission_percentage'],
            ['value' => '5', 'description' => 'Commission sur les contributions (%)']
        );

        PlatformSetting::updateOrCreate(
            ['key' => 'maximum_wallet_balance'],
            ['value' => '1000000', 'description' => 'Solde maximum du wallet (XAF)']
        );

        $this->command->info('Platform settings seeded successfully!');
    }
}
