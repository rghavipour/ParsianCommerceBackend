<?php

namespace App\Data\Auth;

use App\Models\User;

readonly class AuthSessionData
{
    public function __construct(
        public string $token,
        public string $tokenType,
        public bool $isNew,
        public int $cartMerged,
        public User $user,
    ) {}
}
