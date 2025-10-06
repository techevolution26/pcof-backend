<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Church;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChurchController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $r)
    {
        // per-page control (frontend sends per_page)
        $perPage = (int) $r->get('per_page', 20);
        $term = trim((string) $r->get('q', ''));

        $q = Church::query()->withCount('members');

        if ($term !== '') {
            $q->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('branch', 'like', "%{$term}%");
            });
        }

        // optional: allow sorting, but default to name
        $q->orderBy('name');

        return $q->paginate($perPage);
    }

   public function store(Request $r)
{
    $this->authorize('create', Church::class);

    $data = $r->validate([
        'external_id' => 'nullable|string',
        'name' => 'required|string',
        'branch' => 'nullable|string',
        'slug' => 'nullable|string|unique:churches,slug',
        'address' => 'nullable|string',
        'pastor' => 'nullable|string',
        'description' => 'nullable|string',
        'admin_user_id' => 'nullable|exists:users,id',
    ]);

    if (empty($data['slug']) && !empty($data['name'])) {
        $candidate = Str::slug($data['name']);
        // ensure uniqueness by appending number if exists
        $base = $candidate;
        $i = 1;
        while (Church::where('slug', $candidate)->exists()) {
            $candidate = $base . '-' . $i++;
        }
        $data['slug'] = $candidate;
    }

    $church = Church::create($data);

    return response()->json($church->loadCount('members'), 201);
}

public function update(Request $r, $id)
{
    $church = Church::findOrFail($id);
    $this->authorize('update', $church);

    $data = $r->validate([
        'external_id' => 'nullable|string',
        'name' => 'sometimes|string',
        'branch' => 'nullable|string',
        'slug' => 'nullable|string|unique:churches,slug,'.$church->id,
        'address' => 'nullable|string',
        'pastor' => 'nullable|string',
        'description' => 'nullable|string',
        'admin_user_id' => 'nullable|exists:users,id',
    ]);

    // if slug omitted but name changed, generate slug
    if (empty($data['slug']) && !empty($data['name'])) {
        $candidate = Str::slug($data['name']);
        $base = $candidate;
        $i = 1;
        while (Church::where('slug', $candidate)->where('id', '<>', $church->id)->exists()) {
            $candidate = $base . '-' . $i++;
        }
        $data['slug'] = $candidate;
    }

    $church->update($data);

    return response()->json($church->fresh()->loadCount('members'));
}


    public function show($id)
    {
        return Church::with(['ministers', 'events', 'sermons', 'members', 'assets'])->findOrFail($id);
    }


    public function destroy($id)
    {
        $church = Church::findOrFail($id);
        $this->authorize('delete', $church);
        $church->delete();

        return response()->json(['message' => 'deleted']);
    }
}
