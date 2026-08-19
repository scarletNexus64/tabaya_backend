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
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('country_code', 3)->nullable()->after('longitude');
            $table->foreignId('region_id')->nullable()->after('country_code')
                ->constrained('regions')->nullOnDelete();
            $table->string('city')->nullable()->after('region_id');

            $table->index('region_id');
            $table->index('country_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
            $table->dropIndex(['region_id']);
            $table->dropIndex(['country_code']);
            $table->dropColumn(['country_code', 'region_id', 'city']);
        });
    }
};
