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
        Schema::table('payments', function (Blueprint $table) {
            // Drop foreign key constraint for company_id if it exists
            // SQLite doesn't support dropping foreign keys directly, so we'll just ensure the column exists without constraint
            // For other databases, uncomment the line below:
            // $table->dropForeign(['company_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Restore foreign key constraint if needed
            // For other databases, uncomment the line below:
            // $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }
};
