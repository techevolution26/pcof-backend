<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DepartmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->role === 'superadmin' || $user->role === 'church_admin' || $user->hasPermissionTo('view departments');
    }

    public function view(User $user, Department $d)
    {
        return $this->viewAny($user);
    }

    public function create(User $user)
    {
        return $user->role === 'superadmin' || $user->role === 'church_admin';
    }

    public function update(User $user, Department $d)
    {
        return $user->role === 'superadmin' || $user->role === 'church_admin';
    }

    public function delete(User $user, Department $d)
    {
        return $user->role === 'superadmin';
    }
}
