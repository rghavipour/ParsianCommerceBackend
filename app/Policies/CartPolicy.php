<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class CartPolicy
{
    /**
     * Only guests or customer accounts may use the inquiry cart (§3).
     */
    public function interact(?User $user): bool
    {
        return $user === null || $user->role === UserRole::Customer;
    }

    /**
     * Only authenticated customers may merge a guest cart.
     */
    public function merge(User $user): bool
    {
        return $user->role === UserRole::Customer;
    }
}
