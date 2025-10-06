<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminSummary extends Model
{
    protected $table = 'admin_summaries';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'total_churches',
        'total_members',
        'total_users',
        'pending_approvals',
        'donations_last_30_days',
        'tithes_last_30_days',
        'recent_payments',
        'refreshed_at',
    ];

    protected $casts = [
        'recent_payments' => 'array',
        'refreshed_at' => 'datetime',
        'donations_last_30_days' => 'decimal:2',
        'tithes_last_30_days' => 'decimal:2',
    ];

    /**
     * Get the singleton instance
     */
    public static function instance(): self
    {
        return static::firstOrCreate(['id' => 1], [
            'total_churches' => 0,
            'total_members' => 0,
            'total_users' => 0,
            'pending_approvals' => 0,
            'donations_last_30_days' => 0,
            'tithes_last_30_days' => 0,
        ]);
    }
}
