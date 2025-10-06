<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assembly extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'church_id',
        'name',
        'assembly_code',
        'planted_at',
        'location',
        'assembly_leader_id',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $dates = [
        'planted_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    // Relationships
    public function church()
    {
        return $this->belongsTo(Church::class);
    }

    public function leader()
    {
        // Many setups: leader might be Member model
        return $this->belongsTo(Member::class, 'assembly_leader_id');
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }
}
