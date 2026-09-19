<?php

declare(strict_types=1);

namespace App\Services\Hall;

use App\Models\HallBooking;
use App\Models\HallRoom;
use Illuminate\Support\Collection;

class HallAvailabilityService
{
    public function conflicts(HallRoom $room, string $startsAt, string $endsAt, ?int $excludeBookingId = null): Collection
    {
        return HallBooking::query()
            ->where('hall_room_id', $room->id)
            ->whereIn('status', ['pending_approval', 'approved', 'confirmed'])
            ->when($excludeBookingId !== null, fn ($query) => $query->where('id', '<>', $excludeBookingId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->orderBy('starts_at')
            ->get();
    }

    public function isAvailable(HallRoom $room, string $startsAt, string $endsAt, ?int $excludeBookingId = null): bool
    {
        return ! $this->conflicts($room, $startsAt, $endsAt, $excludeBookingId)->isNotEmpty();
    }
}
