<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measurement_sessions', function (Blueprint $table) {
            $table->id();

            // Stable public identifier. The device uses it as the idempotency
            // key so a retried upload cannot create a duplicate session.
            $table->uuid('uuid')->unique();

            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();

            // The operator who started the session.
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('consent_id')->nullable()->constrained('consents')->nullOnDelete();

            $table->string('status', 24)->default('pending'); // pending | completed | failed | cancelled
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Screening outcome written after the ML service responds.
            $table->string('screening_outcome', 24)->nullable(); // normal | borderline | high_risk
            $table->unsignedSmallInteger('flagged_count')->default(0);
            $table->jsonb('screening_results')->nullable();
            $table->string('screening_engine', 64)->nullable();
            $table->string('screening_engine_version', 32)->nullable();
            $table->timestamp('screened_at')->nullable();

            // Set when screening could not be performed (e.g. ML service down).
            $table->text('screening_error')->nullable();

            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
            $table->index(['clinic_id', 'status']);
            $table->index('screening_outcome');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurement_sessions');
    }
};
