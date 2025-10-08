<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Church;
use App\Models\Event;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Tithe;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ChurchSummaryController extends Controller
{
    use AuthorizesRequests;

    /**
     * GET /api/admin/churches/{id}/summary
     * Returns summary for a single church (counts, totals, recent items).
     */
    public function summary(Request $r, $id)
    {
        $church = Church::findOrFail($id);

        // policy check (superadmin bypass in policy->before)
        $this->authorize('view', $church);

        $days = (int) $r->get('days', 30);
        $start = Carbon::now()->subDays($days);

        // totals & counts
        $membersCount = (int) Member::where('church_id', $church->id)->count();
        $assetsCount = (int) Asset::where('church_id', $church->id)->count();
        $eventsCount = (int) Event::where('church_id', $church->id)->count();

        // payments and tithes totals in last $days
        $totalPayments = (float) Payment::where('church_id', $church->id)
            ->where('created_at', '>=', $start)
            ->sum('amount');

        $countPayments = (int) Payment::where('church_id', $church->id)
            ->where('created_at', '>=', $start)
            ->count();

        $totalTithes = (float) Tithe::where('church_id', $church->id)
            ->where('created_at', '>=', $start)
            ->sum('amount');

        $countTithes = (int) Tithe::where('church_id', $church->id)
            ->where('created_at', '>=', $start)
            ->count();

        // recent items (limit 10)
        $recentPayments = Payment::where('church_id', $church->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'type', 'amount', 'currency', 'status', 'reference', 'member_id', 'created_at']);

        $recentAssets = Asset::where('church_id', $church->id)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get(['id', 'name', 'asset_tag', 'file_path', 'location', 'created_at']);

        $recentEvents = Event::where('church_id', $church->id)
            ->orderByDesc('starts_at')
            ->limit(6)
            ->get(['id', 'title', 'starts_at', 'location']);

        return response()->json([
            'church' => $church,
            'days' => $days,
            'members_count' => $membersCount,
            'assets_count' => $assetsCount,
            'events_count' => $eventsCount,
            'payments' => [
                'total' => (float) $totalPayments,
                'count' => $countPayments,
            ],
            'tithes' => [
                'total' => (float) $totalTithes,
                'count' => $countTithes,
            ],
            'recent_payments' => $recentPayments,
            'recent_assets' => $recentAssets,
            'recent_events' => $recentEvents,
        ]);
    }
}
