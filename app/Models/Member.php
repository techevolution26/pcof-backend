<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'church_id',
        'assembly_id',
        'first_name',
        'last_name',
        'gender',
        'date_of_birth',
        'membership_date',
        'email',
        'phone',
        'member_number',
        'designation_id',
        'department_id',
        'is_active',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'membership_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function church()
    {
        return $this->belongsTo(Church::class);
    }

    public function assembly()
    {
        return $this->belongsTo(Assembly::class);
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    // app/Models/Member.php
    public function department()
    {
        // assuming members table has department_id column
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function ministers()
    {
        return $this->hasMany(Minister::class, 'member_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function tithes()
    {
        return $this->hasMany(Tithe::class);
    }
}
