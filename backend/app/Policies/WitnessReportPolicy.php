<?php

namespace App\Policies;

use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;

// Los avisos anónimos solo los revisa coordinación: hasta entonces no cuentan para las señales
class WitnessReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCoordinator();
    }

    public function review(User $user, WitnessReport $witnessReport): bool
    {
        return $user->isCoordinator();
    }
}
