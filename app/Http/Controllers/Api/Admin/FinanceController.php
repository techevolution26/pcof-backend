<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Reconciliation;
use App\Models\Tithe;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    use AuthorizesRequests;

    // list payments (donations, event fees, etc.)
    public function payments(Request $r)
    {
        // ensure user can list payments
        $this->authorize('viewAny', Payment::class);

        $q = Payment::query();
        if ($r->church_id) {
            $q->where('church_id', $r->church_id);
        }
        if ($r->type) {
            $q->where('type', $r->type);
        }

        return $q->orderByDesc('created_at')->paginate(30);
    }

    public function show($id)
    {
        $payment = Payment::with(['member', 'event', 'transactions', 'reconciliations'])->findOrFail($id);

        // authorize using policy (PaymentPolicy@view)
        $this->authorize('view', $payment);

        return response()->json($payment);
    }

    /**
     * Approve a submitted payment.
     * POST /api/admin/finance/payments/{id}/approve
     */
    public function approvePayment(Request $r, $id)
    {
        $payment = Payment::findOrFail($id);
        $this->authorize('update', $payment); // ensure policy allows

        // only allow approving submitted payments
        if ($payment->status !== 'submitted') {
            return response()->json(['message' => 'Payment not in submitted state'], 400);
        }

        $payment->status = 'approved';
        $payment->approved_by = $r->user()->id ?? null;
        $payment->approved_at = Carbon::now();
        $payment->save();

        return response()->json($payment);
    }

    public function storePayment(Request $r)
    {
        $this->authorize('create', Payment::class);

        $data = $r->validate([
            'church_id' => 'nullable|exists:churches,id',
            'member_id' => 'nullable|exists:members,id',
            'event_id' => 'nullable|exists:events,id',
            'type' => ['required', 'string', 'in:donation,tithe,event_fee,offering,other'],
            'payment_method' => ['nullable', 'string', 'in:card,mpesa,bank,cash,in-person'],
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'nullable|string|max:8',
            'status' => 'nullable|string',
            'reference' => 'nullable|string|max:191',
            'metadata' => 'nullable|array',
            'description' => 'nullable|string',
        ]);

        $user = $r->user();

        // If church_admin, enforce the church to be their own (avoid abuse)
        if ($user->role === 'church_admin') {
            // override incoming church_id or require match
            $data['church_id'] = $user->church_id;
            if (empty($data['church_id'])) {
                return response()->json(['message' => 'No church associated with account'], 403);
            }
        } else {

        }

        // If a member_id is provided, ensure member belongs to the church (if church_id set)
        if (! empty($data['member_id']) && ! empty($data['church_id'])) {
            $member = \App\Models\Member::find($data['member_id']);
            if (! $member || $member->church_id != $data['church_id']) {
                return response()->json(['message' => 'Member does not belong to the selected church'], 422);
            }
        }

        // Set defaults / audit fields
        $data['status'] = $data['status'] ?? 'submitted';
        $data['created_by'] = $user->id;

        $payment = \App\Models\Payment::create($data);

        return response()->json($payment, 201);
    }

    // tithes
    public function tithes(Request $r)
    {
        $q = Tithe::query();
        if ($r->church_id) {
            $q->where('church_id', $r->church_id);
        }

        return $q->orderByDesc('created_at')->paginate(30);
    }

    public function storeTithe(Request $r)
    {
        $this->authorize('create', Tithe::class);
        $data = $r->validate(['church_id' => 'nullable|exists:churches,id', 'member_id' => 'nullable|exists:members,id', 'amount' => 'required|numeric', 'currency' => 'nullable|string', 'reference' => 'nullable|string']);
        $t = Tithe::create($data);

        return response()->json($t, 201);
    }

    // a summary endpoint (totals by church, last 30 days)
    // App/Http/Controllers/Api/Admin/FinanceController.php

    public function summary(Request $r)
    {
        $churchId = $r->church_id;

        $payments = Payment::when($churchId, function ($q) use ($churchId) {
            $q->where('church_id', $churchId);
        })
            ->selectRaw('type, COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->groupBy('type')
            ->get();

        // Make sure tithes always returns an object with numeric values
        $tithesRow = Tithe::when($churchId, function ($q) use ($churchId) {
            $q->where('church_id', $churchId);
        })
            ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->first();

        $tithes = [
            'total' => (float) ($tithesRow->total ?? 0),
            'count' => (int) ($tithesRow->count ?? 0),
        ];

        return response()->json([
            'payments' => $payments,
            'tithes' => $tithes,
        ]);
    }

    public function adminSummary(Request $r)
    {
        $user = $r->user();
        // allow only superadmin and church_admin
        if (! $user || ! in_array($user->role, ['superadmin', 'church_admin'])) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $days = (int) $r->get('days', 30);
        $start = Carbon::now()->subDays($days);

        // If user is church_admin force church_id to user's church
        $churchId = $r->get('church_id');
        if ($user->role === 'church_admin') {
            $churchId = $user->church_id;
        }

        // Totals for the period
        $paymentsQ_forTotals = Payment::query()->where('created_at', '>=', $start);
        if ($churchId) {
            $paymentsQ_forTotals->where('church_id', $churchId);
        }

        $donations_total = (float) $paymentsQ_forTotals->sum('amount');
        $count_payments = (int) $paymentsQ_forTotals->count();

        // Tithes totals
        $tithesQ = Tithe::query()->where('created_at', '>=', $start);
        if ($churchId) {
            $tithesQ->where('church_id', $churchId);
        }
        $total_tithes = (float) $tithesQ->sum('amount');
        $count_tithes = (int) $tithesQ->count();

        // Pending collections (submitted/pending but not approved)
        $pendingAgg = Payment::query();
        if ($churchId) {
            $pendingAgg->where('church_id', $churchId);
        }
        // you can adjust which statuses count as "pending" in your app
        $pendingAgg->whereIn('status', ['submitted', 'pending']);
        $pendingTotals = $pendingAgg->selectRaw('COALESCE(SUM(amount),0) as total, COUNT(*) as count')->first();
        $pending_collections = [
            'total' => (float) ($pendingTotals->total ?? 0),
            'count' => (int) ($pendingTotals->count ?? 0),
        ];

        // Recent payments (paginated)
        $recentLimit = max(1, (int) $r->get('recent_limit', 20));
        $page = max(1, (int) $r->get('page', 1));

        $paymentsQuery = Payment::with(['member']) // eager load member to avoid N+1
            ->orderByDesc('created_at');

        if ($churchId) {
            $paymentsQuery->where('church_id', $churchId);
        }

        $pag = $paymentsQuery->paginate($recentLimit, ['*'], 'page', $page);

        // normalize recent payments: include member_name and phone for UI convenience
        $recentPayments = $pag->getCollection()->map(function ($p) {
            return [
                'id' => $p->id,
                'type' => $p->type,
                'amount' => (float) $p->amount,
                'currency' => $p->currency ?? null,
                'reference' => $p->reference ?? null,
                'status' => $p->status ?? null,
                'member_id' => $p->member_id ?? null,
                'member_name' => $p->member ? trim(($p->member->first_name ?? '').' '.($p->member->last_name ?? '')) : null,
                'phone' => $p->member->phone ?? null,
                'church_id' => $p->church_id ?? null,
                'created_at' => $p->created_at ? $p->created_at->toDateTimeString() : null,
            ];
        })->toArray();

        // build meta
        $meta = [
            'current_page' => $pag->currentPage(),
            'last_page' => $pag->lastPage(),
            'per_page' => $pag->perPage(),
            'total' => $pag->total(),
        ];

        return response()->json([
            'days' => $days,
            'total_payments' => $donations_total,
            'count_payments' => $count_payments,
            'total_tithes' => $total_tithes,
            'count_tithes' => $count_tithes,
            'pending_collections' => $pending_collections,
            'recent_payments' => $recentPayments,
            'meta' => $meta,
        ]);
    }

    public function getFileUrlAttribute()
    {
        if (empty($this->file_path)) {
            return null;
        }

        // if using public disk and local storage
        return Storage::disk('public')->url($this->file_path);
    }

    /**
     * Monthly summary/ledger for a church (basic)
     * GET /api/admin/finance/ledger?church_id=&year=&month=
     */
    public function ledger(Request $r)
    {
        $user = $r->user();
        $this->authorize('viewAny', Payment::class);

        $churchId = $r->get('church_id') ?? ($user->role === 'church_admin' ? $user->church_id : null);
        if (! $churchId) {
            return response()->json(['message' => 'church_id required'], 400);
        }

        // optionally restrict church_admin
        if ($user->role === 'church_admin' && $user->church_id != $churchId) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $year = (int) $r->get('year', date('Y'));
        $month = (int) $r->get('month', date('n'));

        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        // grouping totals by type per day (or just totals)
        $daily = Payment::where('church_id', $churchId)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, type, SUM(amount) as total')
            ->groupBy(['day', 'type'])
            ->orderBy('day')
            ->get();

        $totals = Payment::where('church_id', $churchId)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('type, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('type')
            ->get();

        return response()->json([
            'period' => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
            'daily' => $daily,
            'totals' => $totals,
        ]);
    }

    /**
     * Export payments CSV
     * GET /api/admin/finance/payments/export
     */
    public function exportPaymentsCsv(Request $r): StreamedResponse
    {
        $user = $r->user();
        $this->authorize('viewAny', Payment::class);

        $q = Payment::query();

        if ($r->get('church_id')) {
            // ensure church_admin only exports their church
            if ($user->role === 'church_admin' && $user->church_id != $r->get('church_id')) {
                return response()->json(['message' => 'Forbidden'], 403);
            }
            $q->where('church_id', $r->get('church_id'));
        } elseif ($user->role === 'church_admin') {
            $q->where('church_id', $user->church_id);
        }

        if ($from = $r->get('from')) {
            $q->whereDate('created_at', '>=', $from);
        }
        if ($to = $r->get('to')) {
            $q->whereDate('created_at', '<=', $to);
        }
        if ($type = $r->get('type')) {
            $q->where('type', $type);
        }

        $q->orderBy('created_at', 'desc');

        $filename = 'payments_export_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($q) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id', 'church_id', 'member_id', 'type', 'amount', 'currency', 'status', 'reference', 'created_at', 'description']);
            // chunk through results to avoid memory problems
            $q->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $r->id,
                        $r->church_id,
                        $r->member_id,
                        $r->type,
                        (string) $r->amount,
                        $r->currency ?? '',
                        $r->status ?? '',
                        $r->reference ?? '',
                        $r->created_at ? $r->created_at->toDateTimeString() : '',
                        $r->description ?? '',
                    ]);
                }
            });
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Create reconciliation record (link bank statement to payment)
     * POST /api/admin/finance/reconciliations
     */
    public function storeReconciliation(Request $r)
    {
        $this->authorize('create', Reconciliation::class);

        $data = $r->validate([
            'payment_id' => 'nullable|exists:payments,id',
            'statement_reference' => 'nullable|string',
            'statement_date' => 'nullable|date',
            'statement_amount' => 'nullable|numeric',
            'notes' => 'nullable|array',
            'status' => 'nullable|in:pending,reconciled,unmatched',
            'church_id' => 'nullable|exists:churches,id',
        ]);

        // if user is church_admin ensure church_id matches
        $user = $r->user();
        if ($user->role === 'church_admin' && ! empty($data['church_id']) && $data['church_id'] != $user->church_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        // optional: enforce church_id from payment if payment provided
        if (! empty($data['payment_id'])) {
            $payment = Payment::find($data['payment_id']);
            if ($payment && $user->role === 'church_admin' && $payment->church_id != $user->church_id) {
                return response()->json(['message' => 'Forbidden'], 403);
            }
        }

        $rec = Reconciliation::create(array_merge($data, ['created_by' => $user->id ?? null]));

        return response()->json($rec, 201);
    }
}
