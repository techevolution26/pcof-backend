<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Event;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Storage;

class EventController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

public function index(Request $r)
{
    $this->authorize('viewAny', Event::class);

    $q = Event::with(['church','assembly']);

    if ($r->q) {
        $q->where('title', 'like', "%{$r->q}%");
    }
    if ($r->church_id) {
        $q->where('church_id', $r->church_id);
    }

    $pag = $q->orderByDesc('starts_at')->paginate(30);

    // Laravel will include accessor image_url in each model thanks to $appends
    return $pag;
}

public function store(Request $r)
{
    $this->authorize('create', Event::class);

    $data = $r->validate([
        'title' => 'required|string|max:255',
        'description' => 'nullable|string',
        'church_id' => 'nullable|exists:churches,id',
        'assembly_id' => 'nullable|exists:assemblies,id',
        'starts_at' => 'nullable|date',
        'ends_at' => 'nullable|date|after_or_equal:starts_at',
        'location' => 'nullable|string|max:255',
        'online' => 'nullable|boolean',
        'image' => 'nullable|file|max:10240',
    ]);

    if ($r->hasFile('image')) {
        $data['image_path'] = $r->file('image')->store('events', 'public');
    }

    $ev = Event::create($data);
    $ev->load(['church','assembly']);

    // image_url accessor will be available
    return response()->json($ev, 201);
}

public function show($id)
{
    $ev = Event::with(['church','assembly'])->findOrFail($id);
    $this->authorize('view', $ev);

    return response()->json($ev);
}

public function update(Request $r, $id)
{
    $ev = Event::findOrFail($id);
    $this->authorize('update', $ev);

    $data = $r->validate([
        'title' => 'sometimes|string|max:255',
        'description' => 'nullable|string',
        'church_id' => 'nullable|exists:churches,id',
        'assembly_id' => 'nullable|exists:assemblies,id',
        'starts_at' => 'nullable|date',
        'ends_at' => 'nullable|date|after_or_equal:starts_at',
        'location' => 'nullable|string|max:255',
        'online' => 'nullable|boolean',
        'image' => 'nullable|file|max:10240',
    ]);

    if ($r->hasFile('image')) {
        if ($ev->image_path) {
            Storage::disk('public')->delete($ev->image_path);
        }
        $data['image_path'] = $r->file('image')->store('events', 'public');
    }

    $ev->update($data);
    $ev->load(['church','assembly']);

    return response()->json($ev);
}

    public function destroy($id)
    {
        $ev = Event::findOrFail($id);
        $this->authorize('delete', $ev);

        if ($ev->image_path) {
            Storage::disk('public')->delete($ev->image_path);
        }
        $ev->delete();

        return response()->json(['message' => 'deleted']);
    }
}
