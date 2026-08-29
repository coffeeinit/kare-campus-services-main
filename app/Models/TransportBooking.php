<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportBooking extends Model
{
    use HasFactory;

    protected $fillable = ['application_id', 'bus_id', 'status', 'starts_at', 'ends_at', 'seat_number', 'assigned_at', 'assigned_by'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'assigned_at' => 'datetime'];
    }

    public function application(): BelongsTo { return $this->belongsTo(TransportApplication::class, 'application_id'); }
    public function bus(): BelongsTo { return $this->belongsTo(TransportBus::class, 'bus_id'); }
    public function assignedBy(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
    public function changeRequests(): HasMany { return $this->hasMany(TransportBookingChangeRequest::class, 'booking_id'); }
}
