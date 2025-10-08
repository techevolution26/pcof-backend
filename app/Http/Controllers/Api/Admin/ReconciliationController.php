<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Payment;
use App\Models\Reconciliation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class ReconciliationController extends BaseController
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * GET /api/admin/finance/reconciliations
     * supports ?church_id=&page=&per_page=&q=&status=
     */
    public function index(Request $r)
    {
        $this->authorize('viewAny', Reconciliation::class);

        $q = Reconciliation::query()->with(['payment', 'creator', 'church'])->orderByDesc('created_at');

        if ($r->get('church_id')) {
            $q->where('church_id', $r->get('church_id'));
        } elseif ($r->user()->role === 'church_admin') {
            $q->where('church_id', $r->user()->church_id);
        }

        if ($r->get('status')) {
            $q->where('status', $r->get('status'));
        }
        if ($r->get('q')) {
            $term = $r->get('q');
            $q->where(function ($sub) use ($term) {
                $sub->where('statement_reference', 'like', "%{$term}%")
                    ->orWhereJsonContains('notes', $term);
            });
        }

        $perPage = (int) $r->get('per_page', 30);

        return $q->paginate($perPage);
    }

    /**
     * POST /api/admin/finance/reconciliations
     */
    public function store(Request $r)
    {
        $this->authorize('create', Reconciliation::class);

        $data = $r->validate([
            'payment_id' => 'nullable|exists:payments,id',
            'church_id' => 'nullable|exists:churches,id',
            'statement_reference' => 'nullable|string|max:255',
            'statement_date' => 'nullable|date',
            'statement_amount' => 'nullable|numeric',
            'notes' => 'nullable|array',
            'status' => 'nullable|in:pending,reconciled,unmatched',
        ]);

        $user = $r->user();

        // church_admin constraints
        if ($user->role === 'church_admin') {
            // enforce church id either from request or infer from payment
            $churchId = $data['church_id'] ?? null;
            if (! $churchId && ! empty($data['payment_id'])) {
                $pay = Payment::find($data['payment_id']);
                $churchId = $pay?->church_id;
            }
            if ($churchId && $churchId != $user->church_id) {
                return response()->json(['message' => 'Forbidden'], 403);
            }
            $data['church_id'] = $churchId ?? $user->church_id;
        }

        $data['created_by'] = $user->id;
        $rec = Reconciliation::create($data);

        return response()->json($rec->load('payment'), 201);
    }

    /**
     * GET /api/admin/finance/reconciliations/{id}
     */
    public function show($id)
    {
        $rec = Reconciliation::with(['payment', 'creator', 'church'])->findOrFail($id);
        $this->authorize('view', $rec);

        return response()->json($rec);
    }

    /**
     * PUT /api/admin/finance/reconciliations/{id}
     */
    public function update(Request $r, $id)
    {
        $rec = Reconciliation::findOrFail($id);
        $this->authorize('update', $rec);

        $data = $r->validate([
            'statement_reference' => 'sometimes|nullable|string|max:255',
            'statement_date' => 'sometimes|nullable|date',
            'statement_amount' => 'sometimes|nullable|numeric',
            'notes' => 'sometimes|nullable|array',
            'status' => 'sometimes|in:pending,reconciled,unmatched',
        ]);

        $rec->update($data);

        return response()->json($rec->fresh()->load('payment'));
    }

    /**
     * DELETE /api/admin/finance/reconciliations/{id}
     */
    public function destroy($id)
    {
        $rec = Reconciliation::findOrFail($id);
        $this->authorize('delete', $rec);
        $rec->delete();

        return response()->json(['message' => 'deleted']);
    }
}
