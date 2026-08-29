<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportBus extends Model
{
    use HasFactory;

    protected $fillable = ['institution_id', 'registration_number', 'name', 'capacity', 'status', 'driver_name', 'driver_phone', 'conductor_name', 'conductor_phone', 'permit_number', 'permit_expires_on', 'photo_path'];

    protected function casts(): array
    {
        return ['permit_expires_on' => 'date'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(TransportBooking::class, 'bus_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(TransportMedia::class, 'bus_id');
    }
}
