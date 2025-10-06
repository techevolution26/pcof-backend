<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Revenue extends Model
{
    use HasFactory;

    protected $fillable = [
        'denomination_id',
        'name',
        'description',
    ];

    public function collections()
    {
        return $this->hasMany(Collection::class);
    }
}
