<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewSelf(User $user, User $target): bool
    {
        return $user->id === $target->id && $user->is_active;
    }

    public function updateSelf(User $user, User $target): bool
    {
        return $user->id === $target->id && $user->is_active;
    }
}
