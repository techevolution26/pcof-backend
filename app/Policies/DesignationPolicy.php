<?php

namespace App\Policies;

use App\Models\Designation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DesignationPolicy
{
    use HandlesAuthorization;

    public function before(User $user, $ability)
    {
        if ($user->role === 'superadmin') {
            return true;
        }
    }

    public function viewAny(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin', 'viewer']);
    }

    public function view(User $user, Designation $designation)
    {
        // allow viewer to view (if you want)
        if ($user->role === 'viewer') {
            return true;
        }

        if ($user->role === 'church_admin') {
            // Allow when designation belongs to the same church as the admin
            return isset($designation->church_id) && $designation->church_id == $user->church_id;
        }

        return false;
    }

    public function create(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Designation $designation)
    {
        if ($user->role === 'church_admin') {
            return isset($designation->church_id) && $designation->church_id == $user->church_id;
        }

        return false;
    }

    public function delete(User $user, Designation $designation)
    {
        if ($user->role === 'church_admin') {
            return isset($designation->church_id) && $designation->church_id == $user->church_id;
        }

        return false;
    }
}
