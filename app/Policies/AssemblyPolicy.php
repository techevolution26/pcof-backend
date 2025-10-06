<?php

namespace App\Policies;

use App\Models\Assembly;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AssemblyPolicy
{
    use HandlesAuthorization;

    /**
     * Global allow for superadmin
     */
    public function before(User $user, $ability)
    {
        if ($user->role === 'superadmin') {
            return true;
        }
    }

    public function viewAny(User $user)
    {
        // allow admins and viewers to list
        return in_array($user->role, ['superadmin', 'church_admin', 'viewer']);
    }

    public function view(User $user, Assembly $assembly)
    {
        if ($user->role === 'church_admin') {
            // allow if user is admin for the assembly's church
            return $assembly->church && $assembly->church->admin_user_id === $user->id;
        }

        // viewer allowed for view
        return $user->role === 'viewer';
    }

    public function create(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Assembly $assembly)
    {
        if ($user->role === 'church_admin') {
            return $assembly->church && $assembly->church->admin_user_id === $user->id;
        }

        return false;
    }

    public function delete(User $user, Assembly $assembly)
    {
        if ($user->role === 'church_admin') {
            return $assembly->church && $assembly->church->admin_user_id === $user->id;
        }

        return false;
    }
}
