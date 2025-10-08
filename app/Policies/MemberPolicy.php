<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function before(User $user)
    {
        if ($user->role === 'superadmin') {
            return true;
        }
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function view(User $user, Member $member): bool
    {
        // superadmin handled in before()
        // allow church_admins to view when the member belongs to their church
        if ($user->role === 'church_admin' && $user->church_id) {
            return (int) $member->church_id === (int) $user->church_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Member $member): bool
    {
        if ($user->role === 'church_admin' && $user->church_id) {
            return (int) $member->church_id === (int) $user->church_id;
        }

        return false;
    }

    public function delete(User $user, Member $member): bool
    {
        if ($user->role === 'church_admin' && $user->church_id) {
            return (int) $member->church_id === (int) $user->church_id;
        }

        return false;
    }
}
