<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HallRoom extends Model
{
    use HasFactory;

    protected $fillable = ['hall_id', 'name', 'block_or_floor', 'capacity', 'description', 'status'];

    protected function casts(): array
    {
        return [];
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(HallAmenity::class, 'hall_room_amenity')->withPivot('is_active')->withTimestamps();
    }

    public function pricing(): HasMany
    {
        return $this->hasMany(HallPricing::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(HallBooking::class);
    }
}
