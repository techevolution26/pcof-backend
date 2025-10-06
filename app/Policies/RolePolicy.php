<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RolePolicy
{
    use HandlesAuthorization;

    public function before(User $user, $ability)
    {
        if ($user->role === 'superadmin' || (method_exists($user, 'hasRole') && $user->hasRole('superadmin'))) {
            return true;
        }
    }

    public function viewAny(User $user): bool
    {
        return $user->role === 'superadmin';
    }

    public function view(User $user, Role $role): bool
    {
        return $user->role === 'superadmin';
    }

    public function create(User $user): bool
    {
        return $user->role === 'superadmin';
    }

    public function update(User $user, Role $role): bool
    {
        return $user->role === 'superadmin';
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->role === 'superadmin';
    }
}
