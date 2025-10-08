<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $r)
    {
        $this->authorize('viewAny', Member::class);

        $q = Member::query()->with(['church', 'assembly', 'designation', 'department']);

        if ($r->church_id) {
            $q->where('church_id', $r->church_id);
        }
        if ($r->assembly_id) {
            $q->where('assembly_id', $r->assembly_id);
        }
        if ($r->q) {
            $q->where(function ($sub) use ($r) {
                $sub->where('first_name', 'like', "%{$r->q}%")
                    ->orWhere('last_name', 'like', "%{$r->q}%")
                    ->orWhere('member_number', 'like', "%{$r->q}%")
                    ->orWhere('email', 'like', "%{$r->q}%");
            });
        }

        return response()->json($q->orderBy('last_name')->paginate(25));
    }

    public function store(Request $r)
    {
        $this->authorize('create', Member::class);

        $data = $r->validate([
            'church_id' => ['nullable', 'exists:churches,id'],
            'assembly_id' => ['nullable', 'exists:assemblies,id'],
            'first_name' => ['required', 'string'],
            'last_name' => ['nullable', 'string'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date'],
            'membership_date' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'unique:members,email'],
            'phone' => ['nullable', 'string'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'member_number' => ['nullable', 'string', 'unique:members,member_number'],
        ]);

        // generate member_number if not supplied
        if (empty($data['member_number'])) {
            $data['member_number'] = Str::upper('M'.substr(sha1(time().rand()), 0, 8));
        }

        $member = Member::create($data);

        return response()->json($member, 201);
    }

    public function show($id)
    {
        $member = Member::with(['church', 'assembly', 'designation', 'ministers', 'department'])->findOrFail($id);
        $this->authorize('view', $member);

        return response()->json($member);
    }

    public function update(Request $r, $id)
    {
        $member = Member::findOrFail($id);
        $this->authorize('update', $member);

        $data = $r->validate([
            'first_name' => ['sometimes', 'string'],
            'last_name' => ['nullable', 'string'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date'],
            'membership_date' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'unique:members,email,'.$member->id],
            'phone' => ['nullable', 'string'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
            'assembly_id' => ['nullable', 'exists:assemblies,id'],
        ]);

        $member->update($data);

        return response()->json($member);
    }

    public function destroy($id)
    {
        $member = Member::findOrFail($id);
        $this->authorize('delete', $member);
        $member->delete();

        return response()->json(['message' => 'deleted']);
    }
}
