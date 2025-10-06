<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Symfony\Component\HttpFoundation\Response;

class UserController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    protected function isSuper($user)
    {
        // If using simple role column or role relations this works
        return $user && ($user->role === 'superadmin' || method_exists($user, 'hasRole') && $user->hasRole('superadmin'));
    }

    public function index(Request $r)
    {
        $this->authorize('viewAny', User::class);

        $q = User::query()->with('roles');

        if ($r->filter === 'pending') {
            $q->where('role', 'church_admin')->where(function ($qq) {
                $qq->where('is_active', false)->orWhereNull('is_active');
            });
        }

        $pag = $q->paginate(30);
        // map role collections to simple arrays to make frontend simpler
        $pag->getCollection()->transform(function ($u) {
            $u->setRelation('roles', $u->roles->map(fn ($r) => $r->name));

            return $u;
        });

        return $pag;
    }

    public function show($id)
    {
        $u = User::with('roles')->findOrFail($id);
        $this->authorize('view', $u);
        // make roles array of names
        $u->setRelation('roles', $u->roles->map(fn ($r) => $r->name));

        return response()->json($u);
    }

    public function approve(Request $r, $id)
    {
        $actor = $r->user();
        if (! $this->isSuper($actor)) {
            return response()->json(['message' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $u = User::findOrFail($id);
        $u->is_active = true;
        $u->save();

        return response()->json(['message' => 'User approved', 'user' => $u]);
    }

    public function revoke(Request $r, $id)
    {
        $actor = $r->user();
        if (! $this->isSuper($actor)) {
            return response()->json(['message' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }
        $u = User::findOrFail($id);
        $u->is_active = false;
        // revoke tokens
        if (method_exists($u, 'tokens')) {
            $u->tokens()->delete();
        }
        $u->save();

        return response()->json(['message' => 'User revoked', 'user' => $u]);
    }

    public function assignRole(Request $r, $id)
    {
        $r->validate(['role' => 'required|string']);
        $actor = $r->user();
        if (! $this->isSuper($actor)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $u = User::findOrFail($id);
        $role = Role::where('name', $r->role)->firstOrFail();
        $u->roles()->syncWithoutDetaching([$role->id]);
        $u->load('roles');
        $u->setRelation('roles', $u->roles->map(fn ($r) => $r->name));

        return response()->json(['message' => 'Role assigned', 'user' => $u]);
    }

    public function removeRole(Request $r, $id, $roleName)
    {
        $actor = $r->user();
        if (! $this->isSuper($actor)) {
            return response()->json(['message' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $u = User::findOrFail($id);
        $role = Role::where('name', $roleName)->firstOrFail();
        $u->roles()->detach($role->id);

        return response()->json(['message' => 'Role removed', 'user' => $u->load('roles')]);
    }
}
