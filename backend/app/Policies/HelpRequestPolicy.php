<?php

namespace App\Policies;

use App\Enums\HelpStatus;
use App\Models\HelpRequest\HelpRequest;
use App\Models\User\User;

// Cualquier profe ve las peticiones abiertas y puede ir: en un aviso urgente vale quien llegue antes
class HelpRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function respond(User $user, HelpRequest $helpRequest): bool
    {
        return $helpRequest->status->isOpen();
    }

    public function claim(User $user, HelpRequest $helpRequest): bool
    {
        return in_array($helpRequest->status, [HelpStatus::Sent, HelpStatus::Seen], true);
    }

    public function resolve(User $user, HelpRequest $helpRequest): bool
    {
        return $helpRequest->status === HelpStatus::OnTheWay
            && ($user->isCoordinator() || $helpRequest->responder_user_id === $user->id);
    }

    public function undoResolution(User $user, HelpRequest $helpRequest): bool
    {
        return $helpRequest->status === HelpStatus::Resolved
            && ($user->isCoordinator() || $helpRequest->responder_user_id === $user->id);
    }

    public function viewResolvedToday(User $user): bool
    {
        return $user->isCoordinator();
    }
}
