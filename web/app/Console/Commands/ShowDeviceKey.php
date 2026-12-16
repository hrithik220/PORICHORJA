<?php

namespace App\Console\Commands;

use App\Models\Device;
use Illuminate\Console\Command;

/**
 * Prints the API key for a device.
 *
 * The key is stored in plain text because the device must present it, but it
 * is not shown in the admin UI after creation. This command is how an
 * operator recovers it.
 */
class ShowDeviceKey extends Command
{
    protected $signature = 'porichorja:device-key {serial?} {--regenerate}';

    protected $description = 'Show (or regenerate) the API key of a Sheba device';

    public function handle(): int
    {
        $serial = $this->argument('serial');

        $device = $serial
            ? Device::where('serial_number', $serial)->first()
            : Device::query()->orderBy('id')->first();

        if (! $device) {
            $this->error('No device found.');

            return self::FAILURE;
        }

        if ($this->option('regenerate')) {
            $device->update(['api_key' => Device::generateApiKey()]);
            $this->warn("A new API key was generated for {$device->name}.");
        }

        $clinicName = $device->clinic?->name ?? '-';

        $this->line("Device:   {$device->name}");
        $this->line("Serial:   {$device->serial_number}");
        $this->line("Clinic:   {$clinicName}");
        $this->line("Status:   {$device->status}");
        $this->line("API key:  {$device->api_key}");

        return self::SUCCESS;
    }
}
