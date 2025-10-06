<?php

namespace App\Providers;

use App\Models\Assembly;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

use App\Models\Department;
use App\Models\Member;
use App\Models\Asset;
use App\Models\Church;
use App\Models\Collection;
use App\Models\Payment;
use App\Models\Tithe;
use App\Models\User;
use App\Policies\DepartmentPolicy;
use App\Policies\MemberPolicy;
use App\Policies\AssetPolicy;
use App\Policies\ReportPolicy;
use App\Policies\ChurchPolicy;
use App\Policies\AssemblyPolicy;
use App\Policies\UserPolicy;
use App\Policies\PaymentPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Assembly::class => AssemblyPolicy::class,
        Department::class => DepartmentPolicy::class,
        Church::class => ChurchPolicy::class,
        Member::class => MemberPolicy::class,
        Asset::class => AssetPolicy::class,
        Collection::class => ReportPolicy::class, // using ReportPolicy for exports
        Tithe::class => ReportPolicy::class,
        Payment::class => ReportPolicy::class,
        Payment::class =>PaymentPolicy::class, // specific policy for payments
        User::class => UserPolicy::class,
        // Report::class => ReportPolicy::class,
    ];

    public function boot()
    {
        $this->registerPolicies();

                Gate::define('is-superadmin', function (User $user) {
            return $user->role === 'superadmin';
        });

        Gate::define('is-church-admin', function (User $user) {
            return in_array($user->role, ['superadmin', 'church_admin']);
        });

        Gate::define('manage-users', function($user) {
        return $user->role === 'superadmin' || $user->hasPermission('manage users');
});
    }
}
