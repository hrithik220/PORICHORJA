<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // The acting user. Nullable because device uploads and failed
            // logins have no authenticated user.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Device uploads are attributed to the device instead.
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();

            // Action verb, e.g. 'reading.created', 'patient.viewed'.
            $table->string('action', 64)->index();

            // The record type the action touched.
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            // Small, non-sensitive context. Never store raw readings here.
            $table->jsonb('context')->nullable();

            $table->timestamp('created_at')->nullable()->index();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
