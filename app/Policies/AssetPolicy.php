<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Asset;

class AssetPolicy
{
    public function before(User $user)
    {
        if ($user->role === 'superadmin') return true;
    }

    public function viewAny(User $user) { return in_array($user->role, ['superadmin','church_admin','viewer']); }
    public function view(User $user, Asset $asset) { return $user->role === 'superadmin' || $user->id === optional($asset->church)->admin_user_id; }
    public function create(User $user) { return in_array($user->role, ['superadmin','church_admin']); }
    public function update(User $user, Asset $asset) { return $user->role === 'superadmin' || $user->id === optional($asset->church)->admin_user_id; }
    public function delete(User $user, Asset $asset) { return $user->role === 'superadmin' || $user->id === optional($asset->church)->admin_user_id; }
}
