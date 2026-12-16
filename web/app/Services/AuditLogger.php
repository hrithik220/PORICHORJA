<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Records an audit trail of access to and changes of health data.
 *
 * Health data access must be traceable, so the service is used for every
 * read of a patient/session record as well as for writes.
 */
class AuditLogger
{
    /**
     * Record an audit entry.
     *
     * @param  array<string, mixed>|null  $context  Small non-sensitive context.
     */
    public function log(
        string $action,
        ?object $subject = null,
        array $context = null,
        ?int $userId = null,
        ?int $deviceId = null,
    ): AuditLog {
        $userId ??= Auth::id();

        return AuditLog::create([
            'user_id' => $userId,
            'device_id' => $deviceId,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255),
            'context' => $context,
            'created_at' => now(),
        ]);
    }

    /**
     * Record an action performed by a device (not a signed-in user).
     */
    public function logDevice(
        string $action,
        int $deviceId,
        ?object $subject = null,
        array $context = null,
    ): AuditLog {
        return $this->log($action, $subject, $context, userId: null, deviceId: $deviceId);
    }
}
