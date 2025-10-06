<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Denomination extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'registration_date',
        'head_office',
        'email',
        'phone',
    ];

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function revenues()
    {
        return $this->hasMany(Revenue::class);
    }

    public function churches()
    {
        return $this->hasMany(Church::class);
    }
}
