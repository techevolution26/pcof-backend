<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\Member;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class EventRsvpController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * GET /api/admin/events/{id}/rsvps
     */
    public function index($eventId)
    {
        $ev = Event::findOrFail($eventId);
        $this->authorize('view', $ev);

        $q = EventRsvp::with(['member'])->where('event_id', $eventId)->orderByDesc('created_at');

        return $q->get();
    }

    /**
     * POST /api/admin/event-rsvps
     */
    public function store(Request $r)
    {
        $this->authorize('create', EventRsvp::class);

        $data = $r->validate([
            'event_id' => 'required|exists:events,id',
            'member_id' => 'nullable|exists:members,id',
            'church_id' => 'nullable|exists:churches,id',
            'status' => 'nullable|in:attending,interested,cancelled',
            'notes' => 'nullable|string',
        ]);

        $user = $r->user();

        $event = Event::findOrFail($data['event_id']);

        // enforce church_admin scoping
        if ($user->role === 'church_admin') {
            // event must be either national or belong to this church
            if ($event->church_id && $event->church_id != $user->church_id) {
                return response()->json(['message' => 'Forbidden'], 403);
            }
            // enforce church_id to be user's church if not national
            $data['church_id'] = $user->church_id;
        } else {
            // if event is church-specific and no church_id provided, set it
            if ($event->church_id && empty($data['church_id'])) {
                $data['church_id'] = $event->church_id;
            }
        }

        // if member_id provided, ensure it belongs to church (if specified)
        if (! empty($data['member_id'])) {
            $member = Member::find($data['member_id']);
            if ($member && ! empty($data['church_id']) && $member->church_id != $data['church_id']) {
                return response()->json(['message' => 'Member does not belong to the selected church'], 422);
            }
        }

        $data['created_by'] = $user->id ?? null;

        $rsvp = EventRsvp::create($data);

        return response()->json($rsvp->load(['member']), 201);
    }

    /**
     * DELETE /api/admin/event-rsvps/{id}
     */
    public function destroy($id)
    {
        $rsvp = EventRsvp::findOrFail($id);
        // authorize using event or rsvp policy
        $this->authorize('delete', $rsvp);

        $rsvp->delete();

        return response()->json(['message' => 'deleted']);
    }
}
