<?php

namespace App\Policies;

use App\Models\Church;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ChurchPolicy
{
    use HandlesAuthorization;

    /**
     * Before hook: superadmin bypasses everything.
     */
    public function before(?User $user, $ability)
    {
        if ($user && $user->role === 'superadmin') {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        // superadmin handled in before(); allow church_admin and viewers as needed
        return in_array($user->role, ['superadmin', 'church_admin', 'viewer']);
    }

    public function view(User $user, Church $church): bool
    {
        // superadmin allowed in before(); church_admin is allowed for their church (if admin_user_id set)
        if ($user->role === 'church_admin') {
            return (int) $church->admin_user_id === (int) $user->id || (int) $church->id === (int) $user->church_id;
        }

        return $user->role === 'superadmin';
    }

    public function create(User $user): bool
    {
        // allow superadmin, optionally allow church_admin
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Church $church): bool
    {
        if ($user->role === 'church_admin') {
            // church admin may update only their own church
            return (int) $church->admin_user_id === (int) $user->id || (int) $church->id === (int) $user->church_id;
        }

        return $user->role === 'superadmin';
    }

    public function delete(User $user, Church $church): bool
    {
        // only superadmins can delete churches
        return $user->role === 'superadmin';
    }
}
