<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Collection extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_date',
        'period_start_date',
        'period_end_date',
        'revenue_id',
        'assembly_id',
        'amount',
        'status',
        'collection_reference',
        'description',
        'collection_method',
        'sunday_date',
        'created_by',
        'updated_by',
    ];

    public function assembly()
    {
        return $this->belongsTo(related: Church::class);
    }

    public function revenue()
    {
        return $this->belongsTo(Revenue::class);
    }
}
