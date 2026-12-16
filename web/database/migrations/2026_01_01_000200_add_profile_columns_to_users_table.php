<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Role drives authorization. Kept as a string (not an enum) so a new
            // role can be added without a migration that locks the table.
            $table->string('role', 32)->default('patient')->index();

            // Clinic operators and doctors are scoped to a clinic.
            $table->foreignId('clinic_id')->nullable()->constrained('clinics')->nullOnDelete();

            $table->string('phone', 32)->nullable();
            $table->string('locale', 8)->default('en');
            $table->string('license_number', 64)->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'clinic_id', 'phone', 'locale', 'license_number', 'is_active',
            ]);
        });
    }
};
