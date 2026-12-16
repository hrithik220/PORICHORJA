<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

/**
 * Authorization rules for patient records.
 */
class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isPatient();
    }

    public function view(User $user, Patient $patient): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPatient()) {
            return $patient->user_id === $user->id;
        }

        return $patient->clinic_id === $user->clinic_id;
    }

    /**
     * Operators register patients; admins may also do so.
     */
    public function create(User $user): bool
    {
        return $user->isOperator() || $user->isAdmin();
    }

    public function update(User $user, Patient $patient): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator() && $patient->clinic_id === $user->clinic_id;
    }
}
