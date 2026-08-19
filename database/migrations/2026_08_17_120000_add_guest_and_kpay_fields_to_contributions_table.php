<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permet la contribution SANS COMPTE (donateur invité) et rattache la
 * contribution à la transaction KPay correspondante.
 *
 * Note SQLite : Laravel 12 gère nativement ->change() en reconstruisant la
 * table (les clés étrangères et index existants sont préservés). Le
 * changement de nullabilité est isolé dans son propre appel Schema::table()
 * pour ne pas mélanger reconstruction de table et ajout de colonnes.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. user_id devient nullable : une contribution peut être anonyme/invitée.
        Schema::table('contributions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        // 2. Coordonnées du donateur invité + références de paiement KPay.
        Schema::table('contributions', function (Blueprint $table) {
            if (! Schema::hasColumn('contributions', 'guest_name')) {
                $table->string('guest_name')->nullable()->after('user_id');
            }

            if (! Schema::hasColumn('contributions', 'guest_email')) {
                $table->string('guest_email')->nullable()->after('guest_name');
            }

            if (! Schema::hasColumn('contributions', 'guest_phone')) {
                $table->string('guest_phone')->nullable()->after('guest_email');
            }

            if (! Schema::hasColumn('contributions', 'payment_reference')) {
                // Référence interne KPay (ex. KPAY-20260514-ABC123).
                $table->string('payment_reference')->nullable()->after('payment_method');
            }

            if (! Schema::hasColumn('contributions', 'payment_id')) {
                // Identifiant du paiement côté KPay (ex. pay_abc123).
                $table->string('payment_id')->nullable()->after('payment_reference');
            }

            if (! Schema::hasColumn('contributions', 'payment_external_id')) {
                // Notre identifiant d'idempotence transmis à KPay (TBY-...).
                $table->string('payment_external_id')->nullable()->after('payment_id');
            }

            if (! Schema::hasColumn('contributions', 'payment_provider')) {
                // Opérateur / moyen employé (ex. MTN_MOMO_CMR, CARD, PAYPAL).
                $table->string('payment_provider')->nullable()->after('payment_external_id');
            }
        });

        // 3. Index de recherche pour le polling front et les webhooks.
        Schema::table('contributions', function (Blueprint $table) {
            $table->index('payment_reference', 'contributions_payment_reference_index');
            $table->index('payment_id', 'contributions_payment_id_index');
            $table->index('payment_external_id', 'contributions_payment_external_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            $table->dropIndex('contributions_payment_reference_index');
            $table->dropIndex('contributions_payment_id_index');
            $table->dropIndex('contributions_payment_external_id_index');
        });

        Schema::table('contributions', function (Blueprint $table) {
            $table->dropColumn([
                'guest_name',
                'guest_email',
                'guest_phone',
                'payment_reference',
                'payment_id',
                'payment_external_id',
                'payment_provider',
            ]);
        });

        Schema::table('contributions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
