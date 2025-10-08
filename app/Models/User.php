<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_active', 'church_id', 'approved_at', 'approved_by',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    public function churchesAdministered()
    {
        // if using admin_user_id on churches
        return $this->hasMany(Church::class, 'admin_user_id');
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function hasRole($role)
    {
        if (is_string($role)) {
            return $this->roles()->pluck('name')->contains($role);
        }

        return $this->roles->contains('id', $role->id ?? null);
    }

    public function assignRole($roleName)
    {
        $role = Role::where('name', $roleName)->first();
        if ($role) {
            $this->roles()->syncWithoutDetaching([$role->id]);
        }

        return $this;
    }

    public function removeRole($roleName)
    {
        $role = Role::where('name', $roleName)->first();
        if ($role) {
            $this->roles()->detach($role->id);
        }

        return $this;
    }

    public function hasPermission($permissionName)
    {
        return $this->roles()->with('permissions')->get()->pluck('permissions')->flatten()->pluck('name')->contains($permissionName);
    }

    // app/Models/User.php
    public function isSuper()
    {
        return $this->role === 'superadmin';
    }

    public function isChurchAdmin()
    {
        return $this->role === 'church_admin';
    }

    public function church()
    {
        return $this->belongsTo(Church::class);
    }
}
