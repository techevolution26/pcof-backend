<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Minister;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
// use App\Http\Controllers\Controller;
use Illuminate\Routing\Controller as BaseController;

class MinisterController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $r)
    {
        $this->authorize('viewAny', Minister::class);
        $q = Minister::with(['member', 'church', 'department', 'designation']);
        if ($r->church_id) {
            $q->where('church_id', $r->church_id);
        }
        if ($r->department_id) {
            $q->where('department_id', $r->department_id);
        }
        if ($r->q) {
            $q->whereHas('member', fn ($s) => $s->where('first_name', 'like', "%{$r->q}%")->orWhere('last_name', 'like', "%{$r->q}%"));
        }

        return $q->orderByDesc('active')->paginate(30);
    }

    public function store(Request $r)
    {
        $this->authorize('create', Minister::class);
        $data = $r->validate([
            'member_id' => 'required|exists:members,id',
            'church_id' => 'nullable|exists:churches,id',
            'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id',
            'title' => 'nullable|string',
            'notes' => 'nullable|string',
            'started_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
            'active' => 'nullable|boolean',
        ]);
        $m = Minister::create($data);

        return response()->json($m, 201);
    }

    public function show($id)
    {
        $m = Minister::with(['member', 'church', 'department', 'designation'])->findOrFail($id);
        $this->authorize('view', $m);

        return response()->json($m);
    }

    public function update(Request $r, $id)
    {
        $m = Minister::findOrFail($id);
        $this->authorize('update', $m);
        $data = $r->validate([
            'church_id' => 'nullable|exists:churches,id',
            'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id',
            'title' => 'nullable|string',
            'notes' => 'nullable|string',
            'started_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
            'active' => 'nullable|boolean',
        ]);
        $m->update($data);

        return response()->json($m);
    }

    public function destroy($id)
    {
        $m = Minister::findOrFail($id);
        $this->authorize('delete', $m);
        $m->delete();

        return response()->json(['message' => 'deleted']);
    }
}
