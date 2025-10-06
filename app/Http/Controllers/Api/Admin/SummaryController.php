<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Church;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Tithe;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;

class SummaryController extends BaseController
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * GET /api/admin/summary
     */
    public function index(Request $request)
    {

        $days = (int) $request->get('days', 30);
        $since = Carbon::now()->subDays($days);

        // Prefer reading from precomputed table/view if exists
        $summaryRow = null;
        if (DB::getSchemaBuilder()->hasTable('admin_summaries')) {
            $summaryRow = DB::table('admin_summaries')->orderByDesc('refreshed_at')->first();
        } elseif (DB::getSchemaBuilder()->hasTable('admin_summary')) {
            $summaryRow = DB::table('admin_summary')->orderByDesc('refreshed_at')->first();
        }

        if ($summaryRow) {
            // Map row fields -> canonical keys (cast to floats/ints)
            $totalChurches = isset($summaryRow->total_churches) ? (int)$summaryRow->total_churches : (int)($summaryRow->churches ?? 0);
            $totalMembers = isset($summaryRow->total_members) ? (int)$summaryRow->total_members : (int)($summaryRow->members ?? 0);
            $pendingApprovals = isset($summaryRow->pending_approvals) ? (int)$summaryRow->pending_approvals : (int)($summaryRow->pending ?? 0);
            $donationsLast = isset($summaryRow->donations_last_30_days) ? (float)$summaryRow->donations_last_30_days : (float)($summaryRow->donations_last_30 ?? 0);
            $tithesLast = isset($summaryRow->tithes_last_30_days) ? (float)$summaryRow->tithes_last_30_days : (float)($summaryRow->tithes_last_30 ?? 0);

            return response()->json([
                'total_churches' => $totalChurches,
                'churches' => $totalChurches,
                'total_members' => $totalMembers,
                'members' => $totalMembers,
                'pending_approvals' => $pendingApprovals,
                'donations_last_'.$days.'_days' => $donationsLast,
                'donations_last_30_days' => $donationsLast,
                'tithes_last_'.$days.'_days' => $tithesLast,
                'tithes_last_30_days' => $tithesLast,
                'refreshed_at' => $summaryRow->refreshed_at ?? now(),
            ]);
        }

        // Fallback: compute on-the-fly
        $totalChurches = Church::count();
        $totalMembers = Member::count();
        $totalUsers = User::count();

        $pendingApprovals = User::where('role', 'church_admin')
            ->where(function ($q) { $q->where('is_active', false)->orWhereNull('is_active'); })
            ->count();

        $donationsTotal = Payment::where('created_at', '>=', $since)->sum('amount') ?: 0;
        $tithesTotal = Tithe::where('created_at', '>=', $since)->sum('amount') ?: 0;

        return response()->json([
            'total_churches' => (int) $totalChurches,
            'churches' => (int) $totalChurches,
            'total_members' => (int) $totalMembers,
            'members' => (int) $totalMembers,
            'total_users' => (int) $totalUsers,
            'pending_approvals' => (int) $pendingApprovals,
            'donations_last_'.$days.'_days' => (float) $donationsTotal,
            'donations_last_30_days' => (float) $donationsTotal,
            'tithes_last_'.$days.'_days' => (float) $tithesTotal,
            'tithes_last_30_days' => (float) $tithesTotal,
            'refreshed_at' => now(),
        ]);
    }
}
