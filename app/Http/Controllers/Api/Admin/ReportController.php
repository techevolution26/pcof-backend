<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Tithe;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use AuthorizesRequests;

    public function paymentsSummary(Request $r)
    {
        $this->authorize('viewAny', Payment::class);

        $q = Payment::query();
        if ($r->church_id) $q->where('church_id', $r->church_id);
        if ($r->from) $q->whereDate('created_at', '>=', $r->from);
        if ($r->to) $q->whereDate('created_at', '<=', $r->to);

        $summary = $q->selectRaw('type, count(*) as count, sum(amount) as total')
                    ->groupBy('type')
                    ->get();

        return response()->json($summary);
    }

    /**
     * Stream CSV of payments (paged/filtered)
     */
    public function exportPaymentsCsv(Request $r): StreamedResponse
    {
        $this->authorize('export', Payment::class);

        $filename = 'payments_'.now()->format('Ymd_His').'.csv';

        $query = Payment::query()->with('church','member');

        if ($r->church_id) $query->where('church_id', $r->church_id);
        if ($r->from) $query->whereDate('created_at','>=',$r->from);
        if ($r->to) $query->whereDate('created_at','<=',$r->to);

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');
            // header
            fputcsv($handle, ['id','church','type','amount','currency','status','reference','member','created_at']);

            $query->orderBy('created_at')->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $r->id,
                        optional($r->church)->name,
                        $r->type,
                        $r->amount,
                        $r->currency,
                        $r->status,
                        $r->reference,
                        optional($r->member)->first_name.' '.optional($r->member)->last_name,
                        $r->created_at,
                    ]);
                }
            });

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportTithesCsv(Request $r): StreamedResponse
    {
        $this->authorize('export', Tithe::class);

        $filename = 'tithes_'.now()->format('Ymd_His').'.csv';

        $query = Tithe::query()->with('church','member');

        if ($r->church_id) $query->where('church_id', $r->church_id);
        if ($r->from) $query->whereDate('created_at','>=',$r->from);
        if ($r->to) $query->whereDate('created_at','<=',$r->to);

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id','church','member','amount','currency','reference','created_at']);

            $query->orderBy('created_at')->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $r->id,
                        optional($r->church)->name,
                        optional($r->member)->first_name.' '.optional($r->member)->last_name,
                        $r->amount,
                        $r->currency,
                        $r->reference,
                        $r->created_at,
                    ]);
                }
            });

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function membersCsv(Request $r): StreamedResponse
    {
        $this->authorize('export', Member::class);

        $filename = 'members_'.now()->format('Ymd_His').'.csv';
        $query = Member::query()->with('church','assembly','designation');

        if ($r->church_id) $query->where('church_id', $r->church_id);

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id','first_name','last_name','email','phone','member_number','church','assembly','designation','created_at']);

            $query->orderBy('last_name')->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $m) {
                    fputcsv($handle, [
                        $m->id,
                        $m->first_name,
                        $m->last_name,
                        $m->email,
                        $m->phone,
                        $m->member_number,
                        optional($m->church)->name,
                        optional($m->assembly)->name,
                        optional($m->designation)->name,
                        $m->created_at,
                    ]);
                }
            });

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
