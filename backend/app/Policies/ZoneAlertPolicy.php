<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\ZoneAlertStatus;
use App\Models\User\User;
use App\Models\ZoneAlert\ZoneAlert;

class ZoneAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::Teacher, UserRole::Coordinator], true);
    }

    public function view(User $user, ZoneAlert $alert): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function claim(User $user, ZoneAlert $alert): bool
    {
        return $this->viewAny($user) && $alert->status === ZoneAlertStatus::Pending;
    }

    public function resolve(User $user, ZoneAlert $alert): bool
    {
        return $this->viewAny($user)
            && $alert->status === ZoneAlertStatus::OnTheWay
            && ($user->isCoordinator() || $alert->claimed_by === $user->id);
    }
}
