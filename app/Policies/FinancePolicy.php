<?php
namespace App\Policies;
use App\Models\User;
use App\Models\Finance;
use Illuminate\Auth\Access\HandlesAuthorization;
class FinancePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view finances');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Finance $finance): bool
    {
        return $user->hasPermissionTo('view finances');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create finances');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Finance $finance): bool
    {
        return $user->hasPermissionTo('update finances');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Finance $finance): bool
    {
        return $user->hasPermissionTo('delete finances');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Finance $finance): bool
    {
        return $user->hasPermissionTo('restore finances');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Finance $finance): bool
    {
        return $user->hasPermissionTo('force delete finances');
    }
}
