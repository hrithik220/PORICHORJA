<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['clinic_id', 'name', 'serial_number', 'api_key', 'firmware_version', 'status', 'last_seen_at'])]
#[Hidden(['api_key'])]
class Device extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function measurementSessions(): HasMany
    {
        return $this->hasMany(MeasurementSession::class);
    }

    /**
     * Generate a new public API key for this device.
     *
     * The key is only shown once at creation time. It is stored in plain text
     * because the device must present it on every request, but it is never
     * exposed through the normal API or the UI after creation.
     */
    public static function generateApiKey(): string
    {
        return 'sk_'.Str::random(48);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
