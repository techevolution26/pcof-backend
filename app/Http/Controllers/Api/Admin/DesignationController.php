<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Designation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Validation\Rule;

class DesignationController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * GET /api/admin/designations
     */
    // public function index(Request $request)
    // {
    //     $this->authorize('viewAny', Designation::class);

    //     $q = Designation::query()->with(['department', 'church']);

    //     if ($request->has('church_id')) {
    //         $q->where('church_id', $request->get('church_id'));
    //     }

    //     if ($search = $request->get('q')) {
    //         $q->where('name', 'like', "%{$search}%");
    //     }

    //     $perPage = (int) $request->get('per_page', 25);

    //     return response()->json($q->paginate($perPage));
    // }

    // /**
    //  * POST /api/admin/designations
    //  */
    // public function store(Request $request)
    // {
    //     $this->authorize('create', Designation::class);

    //     $data = $request->validate([
    //         'church_id' => ['required', 'integer', 'exists:churches,id'],
    //         'department_id' => ['nullable', 'integer', 'exists:departments,id'],
    //         'name' => ['required', 'string', 'max:150'],
    //         'description' => ['nullable', 'string'],
    //         'is_hierarchy_leader_designation' => ['nullable', Rule::in(['yes', 'no'])],
    //         'is_department_leader_designation' => ['nullable', Rule::in(['yes', 'no'])],
    //         'is_minister_title_designation' => ['nullable', Rule::in(['yes', 'no'])],
    //     ]);

    //     $designation = Designation::create($data);

    //     return response()->json($designation->fresh(), 201);
    // }

    // /**
    //  * GET /api/admin/designations/{id}
    //  */
    // public function show($id)
    // {
    //     $designation = Designation::with(['department', 'church'])->findOrFail($id);
    //     $this->authorize('view', $designation);

    //     return response()->json($designation);
    // }

    // /**
    //  * PUT/PATCH /api/admin/designations/{id}
    //  */
    // public function update(Request $request, $id)
    // {
    //     $designation = Designation::findOrFail($id);
    //     $this->authorize('update', $designation);

    //     $data = $request->validate([
    //         'church_id' => ['nullable', 'integer', 'exists:churches,id'],
    //         'department_id' => ['nullable', 'integer', 'exists:departments,id'],
    //         'name' => ['sometimes', 'required', 'string', 'max:150'],
    //         'description' => ['nullable', 'string'],
    //         'is_hierarchy_leader_designation' => ['nullable', Rule::in(['yes', 'no'])],
    //         'is_department_leader_designation' => ['nullable', Rule::in(['yes', 'no'])],
    //         'is_minister_title_designation' => ['nullable', Rule::in(['yes', 'no'])],
    //     ]);

    //     $designation->update($data);

    //     return response()->json($designation->fresh());
    // }

    // /**
    //  * DELETE /api/admin/designations/{id}
    //  */
    // public function destroy($id)
    // {
    //     $designation = Designation::findOrFail($id);
    //     $this->authorize('delete', $designation);

    //     $designation->delete();

    //     return response()->json(['message' => 'Designation deleted']);
    // }
    public function index()
    {
        $this->authorize('viewAny', Designation::class);

        return Designation::orderBy('name')->paginate(40);
    }
    // app/Http/Controllers/Api/Admin/DesignationController.php

    public function store(Request $r)
    {
        $this->authorize('create', Designation::class); // if using policy

        $data = $r->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
            'church_id' => 'nullable|exists:churches,id',
        ]);

        $designation = Designation::create($data);

        return response()->json($designation, 201);
    }

    public function show($id)
    {
        $d = Designation::findOrFail($id);
        $this->authorize('view', $d);

        return response()->json($d);
    }

    public function update(Request $r, $id)
    {
        $d = Designation::findOrFail($id);
        $this->authorize('update', $d);
        $data = $r->validate(['name' => 'sometimes|string', 'description' => 'nullable|string']);
        $d->update($data);

        return response()->json($d);
    }

    public function destroy($id)
    {
        $d = Designation::findOrFail($id);
        $this->authorize('delete', $d);
        $d->delete();

        return response()->json(['message' => 'deleted']);
    }
}
