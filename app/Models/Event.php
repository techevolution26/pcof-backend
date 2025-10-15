<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'church_id',
        'assembly_id',   // <- ensure this exists
        'title',
        'description',
        'starts_at',
        'ends_at',
        'location',
        'location_url',
        'online',
        'image_path',
        'capacity',
        'is_cancelled',
        'is_national',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'online' => 'boolean',
        'is_cancelled' => 'boolean',
    ];

    // add accessor to return full URL (or null)
    protected $appends = ['image_url', 'scope'];

    public function getScopeAttribute()
    {
        return $this->church_id ? 'church' : 'national';
    }

    public function getImageUrlAttribute()
    {
        if (! $this->image_path) {
            return null;
        }

        // Storage::url returns a storage path (e.g. /storage/events/xxx.jpg).
        // url(...) returns absolute URL based on app url.
        return url(Storage::url($this->image_path));
    }

    public function church()
    {
        return $this->belongsTo(Church::class);
    }

    public function assembly()
    {
        return $this->belongsTo(Assembly::class);
    }

    public function rsvps()
    {
        return $this->hasMany(Rsvp::class, 'event_id');
    }

    public function attendees()
    {
        return $this->hasMany(Attendance::class, 'event_id');
    }
}
