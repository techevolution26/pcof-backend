<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Designation extends Model
{
    use HasFactory;

    protected $fillable = [
        'church_id',
        'department_id',
        'name',
        'description',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function church()
    {
        return $this->belongsTo(Church::class);
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }
}
