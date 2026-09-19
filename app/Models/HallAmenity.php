<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class HallAmenity extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'default_price', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(HallRoom::class, 'hall_room_amenity')->withPivot('is_active')->withTimestamps();
    }

    public function bookings(): BelongsToMany
    {
        return $this->belongsToMany(HallBooking::class, 'hall_booking_amenities')->withPivot('price_at_booking')->withTimestamps();
    }
}
