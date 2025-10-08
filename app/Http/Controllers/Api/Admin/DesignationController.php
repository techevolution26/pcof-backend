<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Designation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Log;

class DesignationController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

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
        $designation = Designation::findOrFail($id);

        try {
            $this->authorize('view', $designation);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            // helpful debug in logs (do not leak sensitive details to clients)
            Log::warning('Designation view denied', [
                'user_id' => auth()->id(),
                'designation_id' => $designation->id,
                'designation_church_id' => $designation->church_id,
                'user_church_id' => auth()->user()->church_id ?? null,
            ]);
            abort(403, 'Forbidden');
        }

        return response()->json($designation);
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
