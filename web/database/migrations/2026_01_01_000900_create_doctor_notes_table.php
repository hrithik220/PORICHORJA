<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_session_id')->constrained('measurement_sessions')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();

            $table->text('body');
            $table->string('locale', 8)->default('en');
            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
            $table->index('measurement_session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_notes');
    }
};
