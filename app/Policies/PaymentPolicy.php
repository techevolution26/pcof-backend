<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        // allow superadmin and church_admin; extend to permissions if you have spatie/permission
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function view(User $user, Payment $payment): bool
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function update(User $user, Payment $payment): bool
    {
        return in_array($user->role, ['superadmin', 'church_admin']);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return in_array($user->role, ['superadmin']);
    }
}
