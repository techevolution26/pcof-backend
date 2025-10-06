<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\AdminSummary;
use App\Models\Church;
use App\Models\Member;
use App\Models\User;
use App\Models\Payment;
use App\Models\Tithe;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
class RefreshAdminSummary extends Command
{
    protected $signature = 'admin:refresh-summary';
    protected $description = 'Refresh the admin summary statistics';
   Public function handle()
{
    $since = now()->subDays(30);
    $row = [
        'total_churches' => Church::count(),
        'total_members' => Member::count(),
        'total_users' => User::count(),
        'pending_approvals' => User::where('role','church_admin')->where(fn($q)=>$q->where('is_active',false)->orWhereNull('is_active'))->count(),
        'donations_last_30_days' => (float)Payment::where('created_at','>=',$since)->sum('amount'),
        'tithes_last_30_days' => (float)Tithe::where('created_at','>=',$since)->sum('amount'),
        'recent_payments' => Payment::orderByDesc('created_at')->limit(10)->get()->toJson(),
        'refreshed_at' => now(),
        'updated_at' => now(),
    ];
    DB::table('admin_summaries')->updateOrInsert(['id' => 1], $row);
}
    }
