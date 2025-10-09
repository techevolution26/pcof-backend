<?php

namespace App\Policies;

use App\Models\EventRsvp;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EventRsvpPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin', 'viewer']);
    }

    public function view(User $user, EventRsvp $eventRsvp)
    {
        return true;
    } // refine by church-admin ownership

    public function create(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, EventRsvp $eventRsvp)
    {
        return $user->role === 'superadmin' || ($user->role === 'church_admin' && $user->id === $eventRsvp->event->church->admin_user_id);
    }

    public function delete(User $user, EventRsvp $eventRsvp)
    {
        return $this->update($user, $eventRsvp);
    }
}
