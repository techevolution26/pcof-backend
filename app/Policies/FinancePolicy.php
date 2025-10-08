<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class FinancePolicy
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

    public function view(User $user, Payment $payment)
    {
        if ($user->role === 'church_admin') {
            return isset($payment->church_id) && $payment->church_id == $user->church_id;
        }

        return false;
    }

    public function create(User $user)
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Payment $payment)
    {
        if ($user->role === 'church_admin') {
            return isset($payment->church_id) && $payment->church_id == $user->church_id;
        }

        return false;
    }

    public function delete(User $user, Payment $payment)
    {
        if ($user->role === 'church_admin') {
            return isset($payment->church_id) && $payment->church_id == $user->church_id;
        }

        return false;
    }
}
