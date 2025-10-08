<?php
namespace App\Policies;

use App\Models\Reconciliation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReconciliationPolicy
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
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function view(User $user, Reconciliation $rec)
    {
        if ($user->role === 'church_admin') {
            return $rec->church_id && $rec->church_id == $user->church_id;
        }
        return false;
    }

    public function create(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Reconciliation $rec)
    {
        if ($user->role === 'church_admin') {
            return $rec->church_id && $rec->church_id == $user->church_id;
        }
        return false;
    }

    public function delete(User $user, Reconciliation $rec)
    {
        if ($user->role === 'church_admin') {
            return $rec->church_id && $rec->church_id == $user->church_id;
        }
        return false;
    }
}
