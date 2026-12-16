<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->nullable()->constrained('clinics')->nullOnDelete();

            // Human readable label shown in the admin UI.
            $table->string('name');

            // Hardware identifier burned into the ESP32 firmware.
            $table->string('serial_number', 64)->unique();

            // Public part of the device credential. The secret half is stored
            // as a hash, so a database leak does not yield usable tokens.
            $table->string('api_key', 64)->unique();

            $table->string('firmware_version', 32)->nullable();
            $table->string('status', 24)->default('active'); // active | inactive | maintenance
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
