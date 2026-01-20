<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('type')->default('string');
            $table->text('value')->nullable();
            $table->string('group')->default('general');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Insert default settings
        DB::table('platform_settings')->insert([
            [
                'key' => 'deposit_commission_percentage',
                'type' => 'decimal',
                'value' => '2.00',
                'group' => 'wallet',
                'description' => 'Pourcentage de commission sur les dépôts wallet (en %)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'withdrawal_commission_percentage',
                'type' => 'decimal',
                'value' => '0.00',
                'group' => 'wallet',
                'description' => 'Pourcentage de commission sur les retraits wallet (en %)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'minimum_deposit_amount',
                'type' => 'decimal',
                'value' => '100.00',
                'group' => 'wallet',
                'description' => 'Montant minimum pour un dépôt (XAF)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'minimum_withdrawal_amount',
                'type' => 'decimal',
                'value' => '500.00',
                'group' => 'wallet',
                'description' => 'Montant minimum pour un retrait (XAF)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
