<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Church;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $q = Department::with('church');

        if ($request->has('church_id')) {
            $q->where('church_id', $request->church_id);
        }

        if ($request->has('q')) {
            $q->where('name', 'like', '%' . $request->q . '%');
        }

        return $q->orderBy('name')->paginate(20);
    }

    public function store(Request $request)
    {
        $this->authorizeAction($request);

        $data = $request->validate([
            'church_id' => ['nullable', 'exists:churches,id'],
            'name' => ['required', 'string', 'max:190'],
            'code' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
        ]);

        $dept = Department::create($data);

        return response()->json($dept, 201);
    }

    public function show($id)
    {
        return Department::with(['church', 'designations'])->findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAction($request);

        $dept = Department::findOrFail($id);

        $data = $request->validate([
            'church_id' => ['nullable', 'exists:churches,id'],
            'name' => ['sometimes', 'string', 'max:190'],
            'code' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
        ]);

        $dept->update($data);

        return response()->json($dept);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAction($request);

        $dept = Department::findOrFail($id);
        $dept->delete();

        return response()->json(['message' => 'deleted']);
    }

    protected function authorizeAction(Request $request)
    {
        // lightweight permission: only superadmin or church_admin can mutate
        $user = $request->user();
        if (!$user || !in_array($user->role, ['superadmin', 'church_admin'])) {
            abort(403, 'Forbidden');
        }
    }
}
