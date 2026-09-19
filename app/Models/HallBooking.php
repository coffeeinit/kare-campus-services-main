<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HallBooking extends Model
{
    use HasFactory;

    protected $fillable = ['reference', 'hall_room_id', 'booker_id', 'approval_flow_id', 'event_type', 'event_name', 'purpose', 'club_name', 'department', 'expected_attendees', 'starts_at', 'ends_at', 'current_step', 'status', 'payment_status', 'notes'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(HallRoom::class, 'hall_room_id');
    }

    public function booker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booker_id');
    }

    public function approvalFlow(): BelongsTo
    {
        return $this->belongsTo(HallApprovalFlow::class, 'approval_flow_id');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(HallAmenity::class, 'hall_booking_amenities')->withPivot('price_at_booking')->withTimestamps();
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(HallBookingApproval::class);
    }

    public function isFree(): bool
    {
        return $this->payment_status === 'free';
    }
}
