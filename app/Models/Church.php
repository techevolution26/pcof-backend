<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Church extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'external_id',
        'name',
        'branch',
        'slug',
        'address',
        'pastor',
        'logo_path',
        'description',
        'admin_user_id',
        'is_active',
    ];

    /**
     * Relationships
     */
    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function assemblies()
    {
        return $this->hasMany(Assembly::class);
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }

    public function ministers()
    {
        return $this->hasMany(Minister::class);
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function sermons()
    {
        return $this->hasMany(Sermon::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function tithes()
    {
        return $this->hasMany(Tithe::class);
    }

    public function adminUser()
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function countActiveMembers()
    {
        return $this->members()->where('is_active', true)->count();
    }
}
