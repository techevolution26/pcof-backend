<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'church_id',
        'name',
        'code',
        'slug',
        'description',
    ];

    public function church()
    {
        return $this->belongsTo(Church::class);
    }

    public function designations()
    {
        return $this->hasMany(Designation::class);
    }
     public function ministers() {
        return $this->hasMany(Minister::class);
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }
}
