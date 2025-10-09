<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentPolicy
{
    use HandlesAuthorization;

    public function before(User $user, $ability)
    {
        if ($user->role === 'superadmin') {
            return true; // superadmin bypass
        }
    }

    /** Can list payments? */
    public function viewAny(User $user): bool
    {
        // allow superadmin (handled above), church_admin and viewer to list
        return in_array($user->role, ['church_admin', 'viewer']);
    }

    /** Can view a specific payment? */
    public function view(User $user, Payment $payment): bool
    {
        if ($user->role === 'church_admin') {
            return $payment->church_id && $user->church_id && $payment->church_id == $user->church_id;
        }

        // viewers (read-only) allowed depending on your policy
        return in_array($user->role, ['viewer']);
    }

    public function create(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Payment $payment): bool
    {
        if ($user->role === 'church_admin') {
            return $payment->church_id && $user->church_id && $payment->church_id == $user->church_id;
        }

        return false;
    }

    public function delete(User $user, Payment $payment): bool
    {
        if ($user->role === 'church_admin') {
            return $payment->church_id && $user->church_id && $payment->church_id == $user->church_id;
        }

        return false;
    }
}
