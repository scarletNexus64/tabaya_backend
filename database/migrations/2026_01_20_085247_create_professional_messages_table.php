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
        Schema::create('professional_messages', function (Blueprint $table) {
            $table->id();

            // Expéditeur (utilisateur qui envoie le message)
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Template/Type de message
            $table->enum('message_type', [
                'withdrawal_request',      // Demande de retrait
                'campaign_approval',       // Demande d'approbation de campagne
                'technical_support',       // Support technique
                'general_inquiry',         // Question générale
                'complaint',               // Réclamation
                'other'                    // Autre
            ])->default('general_inquiry');

            // Contenu du message
            $table->string('subject');     // Objet
            $table->string('title');       // Titre
            $table->text('content');       // Contenu

            // Pièces jointes (URLs séparées par virgule ou JSON)
            $table->json('attachments')->nullable();

            // Statut du message
            $table->enum('status', ['pending', 'read', 'replied', 'closed'])->default('pending');

            // Réponse de l'admin (optionnel)
            $table->text('admin_reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('replied_at')->nullable();
            $table->timestamp('read_at')->nullable();

            $table->timestamps();

            // Index
            $table->index('user_id');
            $table->index('message_type');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('professional_messages');
    }
};
