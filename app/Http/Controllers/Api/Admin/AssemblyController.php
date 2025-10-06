<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assembly;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller as BaseController;
use Symfony\Component\HttpFoundation\Response;

class AssemblyController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $r)
    {
        $this->authorize('viewAny', Assembly::class);
        $q = Assembly::with('church');
        if ($r->q) $q->where('name', 'like', "%{$r->q}%");
        if ($r->church_id) $q->where('church_id', $r->church_id);
        return $q->orderBy('name')->paginate(30);
    }

    public function store(Request $r)
    {
        $this->authorize('create', Assembly::class);
        $data = $r->validate([
            'name' => 'required|string|max:191',
            'church_id' => 'nullable|exists:churches,id',
            'description' => 'nullable|string',
        ]);
        $a = Assembly::create($data);
        return response()->json($a, 201);
    }

    public function show($id)
    {
        $a = Assembly::with('church','members')->findOrFail($id);
        $this->authorize('view', $a);
        return response()->json($a);
    }

    public function update(Request $r, $id)
    {
        $a = Assembly::findOrFail($id);
        $this->authorize('update', $a);
        $data = $r->validate([
            'name' => 'sometimes|string|max:191',
            'church_id' => 'nullable|exists:churches,id',
            'description' => 'nullable|string',
        ]);
        $a->update($data);
        return response()->json($a);
    }

    public function destroy($id)
    {
        $a = Assembly::findOrFail($id);
        $this->authorize('delete', $a);
        $a->delete();
        return response()->json(['message' => 'deleted']);
    }
}
