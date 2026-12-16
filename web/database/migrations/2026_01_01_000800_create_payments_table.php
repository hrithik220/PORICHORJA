<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Unique per session: one measurement session is one charge.
            $table->foreignId('measurement_session_id')->constrained('measurement_sessions')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();

            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('BDT');

            // Mock gateway only. No real payment provider is integrated yet.
            $table->string('method', 24)->default('cash'); // cash | mobile | mock_card
            $table->string('status', 24)->default('paid'); // pending | paid | failed | refunded
            $table->string('transaction_ref', 64)->nullable();

            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique('measurement_session_id', 'payments_session_unique');
            $table->index(['clinic_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
