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

        $q = Event::with(['church', 'assembly']);

        if ($r->q) {
            $q->where('title', 'like', "%{$r->q}%");
        }

        // when a church is provided, include both church-specific and national events
        if ($r->church_id) {
            $q->where(function ($sub) use ($r) {
                $sub->where('church_id', $r->church_id)
                    ->orWhere('is_national', true);
            });
        } else {
            // optional: allow filtering by national only
            if ($r->get('is_national') !== null) {
                $q->where('is_national', boolval($r->get('is_national')));
            }
        }

        $pag = $q->orderByDesc('starts_at')->paginate(30);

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
            'is_national' => 'nullable|boolean',
        ]);

        if (! empty($data['is_national'])) {
            $data['church_id'] = null;
        }

        // if marking as national, clear church_id to make it global
        $isNational = ! empty($data['is_national']);
        if ($isNational) {
            // optional: restrict who can create national events
            if ($r->user()->role !== 'superadmin') {
                return response()->json(['message' => 'Only superadmin can create national events'], 403);
            }
            $data['church_id'] = null;
        }

        if ($r->hasFile('image')) {
            $data['image_path'] = $r->file('image')->store('events', 'public');
        }

        $ev = Event::create($data);
        $ev->load(['church', 'assembly']);

        return response()->json($ev, 201);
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
            'is_national' => 'nullable|boolean',
        ]);

        if (! empty($data['is_national'])) {
            $data['church_id'] = null; // national events don't belong to a church
            $data['assembly_id'] = null; // national events don't belong to an assembly
        }

        $isNational = array_key_exists('is_national', $data) ? (bool) $data['is_national'] : $ev->is_national;

        if ($isNational) {
            if ($r->user()->role !== 'superadmin') {
                return response()->json(['message' => 'Only superadmin can mark an event national'], 403);
            }
            $data['church_id'] = null; // national events don't belong to a church
        }

        if ($r->hasFile('image')) {
            if ($ev->image_path) {
                Storage::disk('public')->delete($ev->image_path);
            }
            $data['image_path'] = $r->file('image')->store('events', 'public');
        }

        $ev->update($data);
        $ev->load(['church', 'assembly']);

        return response()->json($ev);
    }

    public function show($id)
    {
        $ev = Event::with(['church', 'assembly'])->findOrFail($id);
        $this->authorize('view', $ev);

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
