<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['uuid', 'patient_id', 'clinic_id', 'device_id', 'operator_id', 'consent_id', 'status', 'started_at', 'completed_at', 'screening_outcome', 'flagged_count', 'screening_results', 'screening_engine', 'screening_engine_version', 'screened_at', 'screening_error'])]
class MeasurementSession extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'screened_at' => 'datetime',
            'screening_results' => 'array',
            'flagged_count' => 'integer',
        ];
    }

    /**
     * Generate a UUID used as the device-facing idempotency key.
     */
    public static function generateUuid(): string
    {
        return (string) Str::uuid();
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function consent(): BelongsTo
    {
        return $this->belongsTo(Consent::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    public function doctorNotes(): HasMany
    {
        return $this->hasMany(DoctorNote::class);
    }

    public function payment(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFlagged(): bool
    {
        return in_array($this->screening_outcome, ['borderline', 'high_risk'], true);
    }
}
