<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            // Public-facing identifier used in the reports.
            $table->string('patient_code', 32)->unique();

            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();

            // The patient user account, when the patient registered online.
            // Nullable: patients may be walk-ins recorded by the operator.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('full_name');
            $table->string('phone', 32)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('blood_group', 8)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'full_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
