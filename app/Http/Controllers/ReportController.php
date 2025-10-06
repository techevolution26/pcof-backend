<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Tithe;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Exports collections (from collections table) as CSV.
     */
    public function exportCollections(Request $request)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['superadmin', 'church_admin'])) {
            abort(403);
        }

        $fileName = 'collections_'.now()->format('Ymd_His').'.csv';

        $callback = function () use ($request) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id', 'assembly_id', 'revenue_id', 'amount', 'collection_method', 'period_start_date', 'period_end_date', 'return_date', 'created_by', 'created_at']);

            $q = Collection::query()->orderByDesc('created_at');

            if ($request->church_id) {
                // collections table references assembly; if you map assembly->church you can adjust query
                $q->where('assembly_id', $request->church_id); // best-effort, adjust if assemblies/church mapping differs
            }

            $q->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $r->id,
                        $r->assembly_id,
                        $r->revenue_id,
                        (string) $r->amount,
                        $r->collection_method,
                        optional($r->period_start_date)->toDateTimeString(),
                        optional($r->period_end_date)->toDateTimeString(),
                        optional($r->return_date)->toDateTimeString(),
                        $r->created_by,
                        optional($r->created_at)->toDateTimeString(),
                    ]);
                }
            });

            fclose($handle);
        };

        return response()->streamDownload($callback, $fileName, ['Content-Type' => 'text/csv']);
    }

    /**
     * Exports tithes as CSV
     */
    public function exportTithes(Request $request)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['superadmin', 'church_admin'])) {
            abort(403);
        }

        $fileName = 'tithes_'.now()->format('Ymd_His').'.csv';

        $callback = function () use ($request) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id', 'member_id', 'church_id', 'amount', 'currency', 'reference', 'created_at']);

            $q = Tithe::query()->orderByDesc('created_at');

            if ($request->church_id) {
                $q->where('church_id', $request->church_id);
            }

            $q->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $r->id,
                        $r->member_id,
                        $r->church_id,
                        (string) $r->amount,
                        $r->currency,
                        $r->reference,
                        optional($r->created_at)->toDateTimeString(),
                    ]);
                }
            });

            fclose($handle);
        };

        return response()->streamDownload($callback, $fileName, ['Content-Type' => 'text/csv']);
    }

    /**
     * Exports members as CSV (delegates to MemberController but kept here for route convenience)
     */
    public function exportMembers(Request $request)
    {
        // delegate to MemberController::exportCsv
        return app(\App\Http\Controllers\MemberController::class)->exportCsv($request);
    }
}
