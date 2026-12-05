<?php

namespace App\Services\Auth;

use App\Models\User;

class MeService
{
    public function updateName(User $user, string $name): User
    {
        $user->update(['name' => $name]);

        return $user->fresh() ?? $user;
    }
}
