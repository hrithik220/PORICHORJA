<?php

namespace App\Policies;

use App\Models\MeasurementSession;
use App\Models\User;

/**
 * Authorization rules for measurement sessions and their readings.
 *
 * Every health record access goes through this policy. The rules are:
 *  - Admin: full access.
 *  - Doctor: sessions of patients registered at their own clinic.
 *  - Clinic operator: sessions of patients registered at their own clinic.
 *  - Patient: only their own sessions.
 */
class MeasurementSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isPatient();
    }

    public function view(User $user, MeasurementSession $session): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // A patient may only see their own sessions.
        if ($user->isPatient()) {
            return $session->patient->user_id === $user->id;
        }

        // Staff are scoped to their clinic.
        return $session->clinic_id === $user->clinic_id;
    }

    /**
     * Only a clinic operator (or admin) may start a session for a patient.
     */
    public function create(User $user, int $patientId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isOperator()) {
            return false;
        }

        return \App\Models\Patient::whereKey($patientId)
            ->where('clinic_id', $user->clinic_id)
            ->exists();
    }

    public function update(User $user, MeasurementSession $session): bool
    {
        return $user->isAdmin() && $session->status !== 'completed';
    }
}
