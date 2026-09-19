<?php

declare(strict_types=1);

namespace App\Services\Hall;

use App\Models\HallAmenity;
use App\Models\HallApprovalFlow;
use App\Models\HallBooking;
use App\Models\HallRoom;
use App\Models\User;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;
use RuntimeException;

class HallBookingService
{
    public function __construct(private readonly DatabaseManager $database, private readonly HallAvailabilityService $availability)
    {
    }

    public function create(array $data, User $booker): HallBooking
    {
        return $this->database->transaction(function () use ($data, $booker): HallBooking {
            $room = HallRoom::query()->lockForUpdate()->findOrFail((int) $data['hall_room_id']);
            if ($room->status !== 'available') {
                throw new RuntimeException('The selected room is not available for booking.');
            }
            if (strtotime((string) $data['starts_at']) >= strtotime((string) $data['ends_at'])) {
                throw new RuntimeException('The booking end time must be after the start time.');
            }
            if (! $this->availability->isAvailable($room, (string) $data['starts_at'], (string) $data['ends_at'])) {
                throw new RuntimeException('The selected room is already booked for the requested time slot.');
            }

            $eventType = (string) ($data['event_type'] ?? 'department');
            $flow = HallApprovalFlow::query()->where('event_type', $eventType)->where('is_active', true)->first()
                ?? HallApprovalFlow::query()->where('event_type', 'general')->where('is_active', true)->first();

            // University-level events raised by admin/registrar auto-confirm.
            $autoApprove = $eventType === 'uni_level' && ($booker->can('halls.manage') || $booker->hasAnyRole(['registrar', 'super_admin', 'system_admin', 'hall_admin']));

            $booking = HallBooking::create([
                'reference' => 'HLB-'.Str::upper(Str::random(10)),
                'hall_room_id' => $room->id,
                'booker_id' => $booker->id,
                'approval_flow_id' => $flow?->id,
                'event_type' => $eventType,
                'event_name' => (string) $data['event_name'],
                'purpose' => $data['purpose'] ?? null,
                'club_name' => $data['club_name'] ?? null,
                'department' => $data['department'] ?? null,
                'expected_attendees' => isset($data['expected_attendees']) ? (int) $data['expected_attendees'] : null,
                'starts_at' => (string) $data['starts_at'],
                'ends_at' => (string) $data['ends_at'],
                'current_step' => 0,
                'status' => $autoApprove ? 'confirmed' : 'pending_approval',
                'payment_status' => 'free',
                'notes' => $data['notes'] ?? null,
            ]);

            $amenityIds = array_map('intval', (array) ($data['amenity_ids'] ?? []));
            foreach ($amenityIds as $amenityId) {
                $amenity = HallAmenity::query()->find($amenityId);
                if ($amenity === null) {
                    continue;
                }
                $booking->amenities()->attach($amenity->id, ['price_at_booking' => $amenity->default_price ?? 0]);
            }

            return $booking->fresh(['room.hall', 'booker', 'approvalFlow', 'amenities']);
        });
    }

    public function update(HallBooking $booking, array $data): HallBooking
    {
        return $this->database->transaction(function () use ($booking, $data): HallBooking {
            $current = HallBooking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! in_array($current->status, ['pending_approval'], true)) {
                throw new RuntimeException('Only pending bookings can be edited.');
            }
            $roomId = isset($data['hall_room_id']) ? (int) $data['hall_room_id'] : (int) $current->hall_room_id;
            $room = HallRoom::query()->findOrFail($roomId);
            $startsAt = (string) ($data['starts_at'] ?? $current->starts_at);
            $endsAt = (string) ($data['ends_at'] ?? $current->ends_at);
            if (! $this->availability->isAvailable($room, $startsAt, $endsAt, (int) $current->id)) {
                throw new RuntimeException('The selected room is already booked for the requested time slot.');
            }
            $current->update([
                'hall_room_id' => $room->id,
                'event_name' => (string) ($data['event_name'] ?? $current->event_name),
                'purpose' => $data['purpose'] ?? $current->purpose,
                'club_name' => $data['club_name'] ?? $current->club_name,
                'department' => $data['department'] ?? $current->department,
                'expected_attendees' => array_key_exists('expected_attendees', $data) ? ($data['expected_attendees'] !== null ? (int) $data['expected_attendees'] : null) : $current->expected_attendees,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'notes' => $data['notes'] ?? $current->notes,
            ]);

            return $current->fresh(['room.hall', 'booker', 'approvalFlow', 'amenities']);
        });
    }

    public function cancel(HallBooking $booking, User $actor): HallBooking
    {
        return $this->database->transaction(function () use ($booking, $actor): HallBooking {
            $current = HallBooking::query()->lockForUpdate()->findOrFail($booking->id);
            if (in_array($current->status, ['cancelled', 'completed', 'rejected'], true)) {
                throw new RuntimeException('This booking can no longer be cancelled.');
            }
            if ((int) $current->booker_id !== (int) $actor->id && ! $actor->can('halls.manage')) {
                throw new RuntimeException('Only the requester or a hall manager can cancel this booking.');
            }
            $current->update(['status' => 'cancelled']);

            return $current->fresh();
        });
    }

    public function destroy(HallBooking $booking): void
    {
        $this->database->transaction(function () use ($booking): void {
            $current = HallBooking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! in_array($current->status, ['pending_approval', 'cancelled', 'rejected'], true)) {
                throw new RuntimeException('Only pending, cancelled, or rejected bookings can be deleted.');
            }
            $current->amenities()->detach();
            $current->approvals()->delete();
            $current->delete();
        });
    }
}
