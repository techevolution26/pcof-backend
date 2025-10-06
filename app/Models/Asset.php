<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'church_id',
        'name',
        'description',
        'asset_tag',
        'location',
        'file_path',
    ];

    public function church()
    {
        return $this->belongsTo(Church::class);
    }

    /**
     * Return public URL for the asset (local disk for now)
     */
    public function getUrlAttribute()
    {
        if (! $this->file_path) {
            return null;
        }
        return asset('storage/'.$this->file_path);
    }
}
