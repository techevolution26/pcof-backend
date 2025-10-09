<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EventPolicy
{
    use HandlesAuthorization;

    // app/Policies/EventPolicy.php
    public function viewAny(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin', 'viewer']);
    }

    public function view(User $user, Event $event)
    {
        return true;
    } // refine by church-admin ownership

    public function create(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Event $event)
    {
        return $user->role === 'superadmin' || ($user->role === 'church_admin' && $user->id === $event->church->admin_user_id);
    }

    public function delete(User $user, Event $event)
    {
        return $this->update($user, $event);
    }
}
