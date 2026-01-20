<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Porteur de projet
            $table->decimal('amount', 15, 2); // Montant demandé
            $table->decimal('fees', 15, 2)->default(0); // Frais de retrait
            $table->decimal('net_amount', 15, 2); // Montant net à recevoir
            $table->string('phone_number'); // Numéro pour Mobile Money
            $table->enum('payment_method', ['mobile_money', 'bank_transfer', 'cash'])->default('mobile_money');
            $table->enum('status', ['pending', 'approved', 'processing', 'completed', 'rejected', 'failed'])->default('pending');
            $table->string('reference')->unique()->nullable(); // Référence de transaction
            $table->string('provider_reference')->nullable(); // Référence FreeMoPay
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->json('provider_response')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['campaign_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
