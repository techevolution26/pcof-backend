<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tithe extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'church_id',
        'member_id',
        'amount',
        'currency',
        'reference',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function church()
    {
        return $this->belongsTo(Church::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
