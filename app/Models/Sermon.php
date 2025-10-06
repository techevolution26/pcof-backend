<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sermon extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'church_id',
        'title',
        'speaker',
        'sermon_date',
        'summary',
        'media_url',
    ];

    protected $casts = [
        'sermon_date' => 'date',
    ];

    public function church()
    {
        return $this->belongsTo(Church::class);
    }
}
