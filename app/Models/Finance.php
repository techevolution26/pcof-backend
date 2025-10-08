<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Finance extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', // e.g., 'collection', 'tithe', 'offering' 'Donations'
        'amount',
        'date',
        'member_id', // foreign key to members table
        'description',
    ];

    // Relationships
    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
