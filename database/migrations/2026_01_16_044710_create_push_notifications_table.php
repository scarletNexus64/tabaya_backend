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
        Schema::create('push_notifications', function (Blueprint $table) {
            $table->id();

            // Destinataire (null = envoi en masse à tous)
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');

            // Type d'envoi
            $table->enum('send_type', ['individual', 'mass'])->default('individual');

            // Contenu de la notification
            $table->string('title');
            $table->text('content');

            // Métadonnées
            $table->json('data')->nullable(); // Données additionnelles (deep links, etc.)

            // Statut d'envoi
            $table->enum('status', ['draft', 'scheduled', 'sending', 'sent', 'failed'])->default('draft');
            $table->timestamp('scheduled_at')->nullable(); // Pour planifier l'envoi
            $table->timestamp('sent_at')->nullable();

            // Statistiques
            $table->integer('recipients_count')->default(0); // Nombre de destinataires
            $table->integer('sent_count')->default(0); // Nombre envoyé avec succès
            $table->integer('failed_count')->default(0); // Nombre échoué

            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            // Index
            $table->index('status');
            $table->index('send_type');
            $table->index('scheduled_at');
            $table->index('sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('push_notifications');
    }
};
