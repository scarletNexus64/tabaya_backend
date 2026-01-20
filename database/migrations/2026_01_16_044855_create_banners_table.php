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
        Schema::create('banners', function (Blueprint $table) {
            $table->id();

            // Contenu de la bannière
            $table->string('title')->nullable(); // Titre optionnel
            $table->text('text'); // Texte de la bannière
            $table->string('image')->nullable(); // Chemin de l'image

            // Lien (optionnel)
            $table->string('link_url')->nullable(); // URL de redirection
            $table->string('link_text')->nullable(); // Texte du bouton/lien

            // Type de bannière
            $table->enum('type', ['info', 'warning', 'success', 'danger', 'promo'])->default('info');

            // Durée et affichage
            $table->timestamp('start_date')->nullable(); // Date de début
            $table->timestamp('end_date')->nullable(); // Date de fin
            $table->integer('duration_days')->nullable(); // Durée en jours (alternative)

            // Position et ordre
            $table->enum('position', ['top', 'bottom', 'middle'])->default('top');
            $table->integer('order')->default(0); // Ordre d'affichage

            // Statut
            $table->boolean('is_active')->default(true);
            $table->boolean('is_closable')->default(true); // L'utilisateur peut fermer la bannière

            // Statistiques (optionnel)
            $table->integer('views_count')->default(0);
            $table->integer('clicks_count')->default(0);

            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            // Index
            $table->index('is_active');
            $table->index('start_date');
            $table->index('end_date');
            $table->index(['is_active', 'start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
