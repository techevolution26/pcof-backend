<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;

class MemberController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware(middleware: 'auth:sanctum');
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Member::class);

        $perPage = (int) $request->get('per_page', 25);
        $query = Member::query();

        if ($q = $request->get('q')) {
            $query->where(function ($qb) use ($q) {
                $qb->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($assemblyId = $request->get('assembly_id')) {
            $query->where('assembly_id', $assemblyId);
        }

        $members = $query->orderBy('last_name')->paginate($perPage);

        return response()->json($members);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Member::class);

        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'gender' => 'required|in:male,female',
            'date_of_birth' => 'nullable|date',
            'email' => 'nullable|email|unique:members,email',
            'phone' => 'required|string|max:100',
            'church_id' => 'nullable|integer|exists:churches,id',
            'assembly_id' => 'required|integer|exists:assemblies,id',
            'designation_id' => 'nullable|integer|exists:designations,id',
        ]);

        $data['created_by'] = Auth::id();
        $member = Member::create($data);

        return response()->json($member, 201);
    }

    public function show(Member $member): JsonResponse
    {
        $this->authorize('view', $member);

        return response()->json($member);
    }

    public function update(Request $request, Member $member): JsonResponse
    {
        $this->authorize('update', $member);

        $data = $request->validate([
            'first_name' => 'sometimes|required|string|max:100',
            'last_name' => 'sometimes|required|string|max:100',
            'gender' => 'sometimes|required|in:male,female',
            'date_of_birth' => 'nullable|date',
            'email' => "nullable|email|unique:members,email,{$member->id}",
            'phone' => 'sometimes|required|string|max:100',
            'assembly_id' => 'nullable|integer|exists:assemblies,id',
            'designation_id' => 'nullable|integer|exists:designations,id',
            'is_active' => 'nullable|in:yes,no',
        ]);

        $data['updated_by'] = Auth::id();
        $member->update($data);

        return response()->json($member);
    }

    public function destroy(Member $member): JsonResponse
    {
        $this->authorize('delete', $member);

        $member->delete();

        return response()->json(['message' => 'Member deleted']);
    }

    /**
     * Export members as CSV (admin-only)
     */
    public function exportCsv(Request $request)
    {
        $this->authorize('export', Member::class);

        $query = Member::query();

        if ($assemblyId = $request->get('assembly_id')) {
            $query->where('assembly_id', $assemblyId);
        }

        $rows = $query->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'email', 'phone', 'assembly_id', 'created_at']);

        $filename = 'members_export_'.now()->format('Ymd_His').'.csv';

        // open a memory stream for writing CSV
        $handle = fopen('php://memory', 'w+');

        // optional header row
        fputcsv($handle, ['id', 'first_name', 'last_name', 'email', 'phone', 'assembly_id', 'created_at']);

        foreach ($rows as $r) {
            fputcsv($handle, [
                $r->id,
                $r->first_name,
                $r->last_name,
                $r->email,
                $r->phone,
                $r->assembly_id,
                $r->created_at ? $r->created_at->toDateTimeString() : null,
            ]);
        }

        rewind($handle);
        $contents = stream_get_contents($handle);
        fclose($handle);

        return response($contents, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
