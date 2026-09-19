<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HallBookingApproval extends Model
{
    use HasFactory;

    protected $fillable = ['hall_booking_id', 'step_label', 'action', 'acted_by', 'acted_at', 'notes'];

    protected function casts(): array
    {
        return ['acted_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(HallBooking::class, 'hall_booking_id');
    }

    public function actedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
