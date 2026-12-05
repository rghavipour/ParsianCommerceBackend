<?php

namespace App\Services\Admin;

use App\Enums\ErrorCode;
use App\Enums\UserRole;
use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserAdminService
{
    /**
     * Update a user's profile/role/active state while enforcing self and last-admin guards (§6.9).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateUser(User $actor, User $target, array $attributes): User
    {
        $newRole = $attributes['role'] ?? $target->role;
        $newRoleEnum = $newRole instanceof UserRole ? $newRole : UserRole::from((string) $newRole);
        $newActive = array_key_exists('is_active', $attributes) ? (bool) $attributes['is_active'] : (bool) $target->is_active;

        if ($actor->id === $target->id && ($newRoleEnum !== $target->role || ! $newActive)) {
            throw new DomainException(ErrorCode::InvalidState, (string) __('admin.notifications.cannot_modify_self'));
        }

        $isDemotingOrDeactivatingAdmin = $target->role === UserRole::Admin
            && $target->is_active
            && ($newRoleEnum !== UserRole::Admin || ! $newActive);

        if ($isDemotingOrDeactivatingAdmin) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->whereKeyNot($target->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                throw new DomainException(ErrorCode::InvalidState, (string) __('admin.notifications.cannot_demote_last_admin'));
            }
        }

        return DB::transaction(function () use ($target, $attributes): User {
            $target->fill($attributes);
            $target->save();

            return $target->fresh() ?? $target;
        });
    }

    /**
     * Revoke all active Sanctum personal access tokens for a user (force logout).
     */
    public function revokeAllTokens(User $target): int
    {
        return (int) $target->tokens()->delete();
    }
}
