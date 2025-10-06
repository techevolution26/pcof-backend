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
        if ($user->role === 'superadmin') {
            return true;
        }

        // allow church_admins seeing members of their churches
        return $user->role === 'church_admin' && $member->church_id && $member->church->admin_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Member $member): bool
    {
        return $user->role === 'superadmin' || ($user->role === 'church_admin' && $member->church && $member->church->admin_user_id === $user->id);
    }

    public function delete(User $user, Member $member): bool
    {
        return $user->role === 'superadmin' || ($user->role === 'church_admin' && $member->church && $member->church->admin_user_id === $user->id);
    }
}
