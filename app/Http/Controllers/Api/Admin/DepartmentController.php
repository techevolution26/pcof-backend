<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Department;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Str;

class DepartmentController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $r)
    {
        $this->authorize('viewAny', Department::class);
        $q = Department::with('church')->orderBy('name');
        if ($r->church_id) {
            $q->where('church_id', $r->church_id);
        }
        if ($r->q) {
            $q->where('name', 'like', "%{$r->q}%");
        }

        return $q->paginate(30);
    }

    public function store(Request $r)
    {
        $this->authorize('create', Department::class);
        $data = $r->validate([
            'church_id' => 'nullable|exists:churches,id',
            'name' => 'required|string|max:191',
            'slug' => 'nullable|string|unique:departments,slug',
            'description' => 'nullable|string',
        ]);
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        $dep = Department::create($data);

        return response()->json($dep, 201);
    }

    public function show($id)
    {
        $dep = Department::with('ministers', 'church')->findOrFail($id);
        $this->authorize('view', $dep);

        return response()->json($dep);
    }

    public function update(Request $r, $id)
    {
        $dep = Department::findOrFail($id);
        $this->authorize('update', $dep);
        $data = $r->validate(['name' => 'sometimes|string', 'description' => 'nullable|string', 'church_id' => 'nullable|exists:churches,id']);
        $dep->update($data);

        return response()->json($dep);
    }

    public function destroy($id)
    {
        $dep = Department::findOrFail($id);
        $this->authorize('delete', $dep);
        $dep->delete();

        return response()->json(['message' => 'deleted']);
    }
}
