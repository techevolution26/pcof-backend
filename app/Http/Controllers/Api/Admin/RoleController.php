<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Role;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index()
    {
        // Only admins/superadmins should access roles
        $this->authorize('viewAny', Role::class);

        return Role::orderBy('name')->get();
    }

    public function store(Request $r)
    {
        $this->authorize('create', Role::class);
        $data = $r->validate([
            'name' => 'required|string|unique:roles,name',
            'label' => 'nullable|string',
        ]);
        $role = Role::create($data);

        return response()->json($role, Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $role = Role::findOrFail($id);
        $this->authorize('view', $role);

        return response()->json($role);
    }

    public function update(Request $r, $id)
    {
        $role = Role::findOrFail($id);
        $this->authorize('update', $role);
        $data = $r->validate([
            'name' => 'required|string|unique:roles,name,'.$role->id,
            'label' => 'nullable|string',
        ]);
        $role->update($data);

        return response()->json($role);
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        $this->authorize('delete', $role);
        $role->delete();

        return response()->json(['message' => 'deleted']);
    }
}
