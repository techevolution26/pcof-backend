<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Tithe;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FinanceController extends Controller
{
    use AuthorizesRequests;

    // list payments (donations, event fees, etc.)
    public function payments(Request $r)
    {
        $q = Payment::query();
        if ($r->church_id) {
            $q->where('church_id', $r->church_id);
        }
        if ($r->type) {
            $q->where('type', $r->type);
        }

        return $q->orderByDesc('created_at')->paginate(30);
    }

    public function storePayment(Request $r)
    {
        $this->authorize('create', Payment::class);
        $data = $r->validate([
            'church_id' => 'nullable|exists:churches,id',
            'type' => 'nullable|string',
            'payment_method' => 'nullable|string',
            'amount' => 'required|numeric',
            'currency' => 'nullable|string',
            'status' => 'nullable|string',
            'reference' => 'nullable|string',
            'metadata' => 'nullable|array',
            'member_id' => 'nullable|exists:members,id',
        ]);
        $p = Payment::create($data);

        return response()->json($p, 201);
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
        // allow only superadmin and church_admin (adjust roles as needed)
        if (! $user || ! in_array($user->role, ['superadmin', 'church_admin'])) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $churchId = $r->get('church_id');
        $days = (int) $r->get('days', 30);
        $start = Carbon::now()->subDays($days);

        $paymentsQ = Payment::query();
        $tithesQ = Tithe::query();

        if ($churchId) {
            $paymentsQ->where('church_id', $churchId);
            $tithesQ->where('church_id', $churchId);
        }

        $totalPayments = (float) $paymentsQ->where('created_at', '>=', $start)->sum('amount');
        $countPayments = (int) $paymentsQ->where('created_at', '>=', $start)->count();

        $totalTithes = (float) $tithesQ->where('created_at', '>=', $start)->sum('amount');
        $countTithes = (int) $tithesQ->where('created_at', '>=', $start)->count();

        $recentPayments = Payment::when($churchId, fn ($q) => $q->where('church_id', $churchId))
            ->orderByDesc('created_at')->limit(20)
            ->get(['id', 'type', 'amount', 'currency', 'status', 'reference', 'church_id', 'member_id', 'created_at']);

        return response()->json([
            'days' => $days,
            'total_payments' => $totalPayments,
            'count_payments' => $countPayments,
            'total_tithes' => $totalTithes,
            'count_tithes' => $countTithes,
            'recent_payments' => $recentPayments,
        ]);
    }

    // in App\Models\Payment.php (and/or Asset model)
public function getFileUrlAttribute()
{
    if (empty($this->file_path)) return null;
    // if using public disk and local storage
    return Storage::disk('public')->url($this->file_path);
}

}
