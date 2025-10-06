<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Global before: superadmin bypasses everything.
     *
     * Return true to allow, false to deny, null to continue to other checks.
     */
    public function before(User $user, $ability)
    {
        if ($user->role === 'superadmin') {
            return true;
        }
    }

    /**
     * Determine whether the user can view any users.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'superadmin' || $user->role === 'viewer';
    }

    /**
     * Determine whether the user can view a given user.
     */
    public function view(User $user, User $model): bool
    {
        // users can view themselves, admins can view others
        return $user->id === $model->id || $user->role === 'superadmin';
    }

    /**
     * Determine whether the user can create users.
     */
    public function create(User $user): bool
    {
        return $user->role === 'superadmin';
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        // allow self-update or superadmin
        return $user->id === $model->id || $user->role === 'superadmin';
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        // don't allow deleting yourself
        if ($user->id === $model->id) {
            return false;
        }
        return $user->role === 'superadmin';
    }
}
