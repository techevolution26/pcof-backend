<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Church;
use App\Models\Transaction;

class Payment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'church_id',
        'member_id',
        'type',
        'payment_method',
        'amount',
        'currency',
        'status',
        'reference',
        'metadata',
        'event_id',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'metadata' => 'array',
    ];

    public function church()
    {
        return $this->belongsTo(Church::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
    public function event()
    {
        return $this->belongsTo(Event::class);
    }
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
    public function reconciliations()
    {
        return $this->hasMany(Reconciliation::class);
    }
}
