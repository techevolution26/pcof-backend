<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Rsvp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicEventController extends Controller
{
    public function index(Request $request)
    {
        $q = Event::query()->where('is_cancelled', false);

        if ($request->has('church_id')) {
            $q->where('church_id', $request->church_id);
        }

        if ($request->has('upcoming') && $request->upcoming) {
            $q->where('starts_at', '>=', now());
        }

        if ($request->has('q')) {
            $q->where('title', 'like', '%' . $request->q . '%');
        }

        return $q->orderBy('starts_at')->paginate(30);
    }

    public function show($id)
    {
        $ev = Event::with(['church', 'rsvps'])->find($id);
        if (!$ev) return response()->json(['message'=>'Not found'], 404);
        return $ev;
    }

    public function rsvp(Request $request, $id)
    {
        $ev = Event::find($id);
        if (!$ev) return response()->json(['message'=>'Event not found'], 404);

        $v = Validator::make($request->all(), [
            'name' => 'required|string|max:190',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:50',
        ]);

        if ($v->fails()) return response()->json(['errors' => $v->errors()], 422);

        $rsvp = Rsvp::create([
            'event_id' => $ev->id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
        ]);

        return response()->json(['message' => 'ok', 'rsvp' => $rsvp], 201);
    }
}
