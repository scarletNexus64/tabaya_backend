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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->text('bio')->nullable()->after('phone');
            $table->string('profile_photo')->nullable()->after('bio');
            $table->enum('role', ['user', 'project_owner', 'admin'])->default('user')->after('profile_photo');
            $table->enum('status', ['active', 'suspended', 'inactive'])->default('active')->after('role');
            $table->string('kyc_status')->default('pending')->after('status');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'bio', 'profile_photo', 'role', 'status', 'kyc_status']);
            $table->dropSoftDeletes();
        });
    }
};
