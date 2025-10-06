<?php

namespace App\Policies;

use App\Models\User;

class ReportPolicy
{
    public function before(User $user)
    {
        if ($user->role === 'superadmin') return true;
    }

    public function viewAny(User $user) { return in_array($user->role, ['superadmin','church_admin','viewer']); }
    public function export(User $user) { return in_array($user->role, ['superadmin','church_admin']); }
}
