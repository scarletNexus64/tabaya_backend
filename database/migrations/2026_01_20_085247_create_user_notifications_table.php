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
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();

            // Destinataire de la notification
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Référence à la push notification d'origine
            $table->foreignId('push_notification_id')->nullable()->constrained()->onDelete('cascade');

            // Contenu de la notification
            $table->string('title');
            $table->text('content');

            // Métadonnées additionnelles
            $table->json('data')->nullable();

            // Type de notification (pour filtrage/catégorisation)
            $table->string('type')->default('general'); // general, campaign, system, etc.

            // Statut de lecture
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();

            $table->timestamps();

            // Index pour performance
            $table->index('user_id');
            $table->index('is_read');
            $table->index('created_at');
            $table->index(['user_id', 'is_read']); // Index composite pour les requêtes courantes
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
