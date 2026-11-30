<?php

namespace App\Policies;

use App\Models\Student\Student;
use App\Models\User\User;

// Un profe solo ve la ficha de los alumnos de los que es tutor o persona de confianza
class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        return $user->isCoordinator()
            || $student->tutor_id === $user->id
            || $student->trustedAdults()->whereKey($user->id)->exists();
    }
}
