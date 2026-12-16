<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_session_id')->constrained('measurement_sessions')->cascadeOnDelete();

            // One of the 7 parameter keys.
            $table->string('parameter', 40);

            $table->decimal('value', 10, 2);

            // Device supplied idempotency key for this individual reading.
            // Unique per session+parameter so a retried batch cannot double up.
            $table->string('reading_key', 64)->nullable();

            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->unique(
                ['measurement_session_id', 'parameter'],
                'readings_session_parameter_unique'
            );
            $table->index(['parameter', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
