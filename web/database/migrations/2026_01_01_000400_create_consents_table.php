<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();

            // The clinic operator who captured consent.
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();

            $table->string('consent_type', 32)->default('data_processing');
            $table->string('locale', 8)->default('en');
            $table->text('statement')->nullable();

            // Signature capture. When the patient cannot sign, the operator
            // records the relationship that authorised consent.
            $table->string('signature_type', 32)->default('operator_witnessed');
            $table->string('witnessed_by')->nullable();

            $table->timestamp('granted_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'granted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
    }
};
