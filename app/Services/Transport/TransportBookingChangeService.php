<?php

declare(strict_types=1);

namespace App\Services\Transport;

use App\Models\TransportBooking;
use App\Models\TransportBookingChangeRequest;
use App\Models\User;
use Illuminate\Database\DatabaseManager;
use RuntimeException;

class TransportBookingChangeService
{
    public function __construct(private readonly DatabaseManager $database)
    {
    }

    public function request(User $user, TransportBooking $booking, array $attributes): TransportBookingChangeRequest
    {
        return $this->database->transaction(function () use ($user, $booking, $attributes): TransportBookingChangeRequest {
            $booking = TransportBooking::query()->with('application.bookingCycle.transportRegistrationConfig')->lockForUpdate()->findOrFail($booking->id);
            if ($booking->status !== 'active' || $booking->application?->status !== 'approved') {
                throw new RuntimeException('Only active approved Transport bookings can be changed.');
            }
            $cycle = $booking->application->bookingCycle;
            $limit = (int) ($cycle?->transportRegistrationConfig?->max_changes ?? 1);
            $used = $booking->changeRequests()->whereIn('status', ['approved', 'pending'])->count();
            if ($used >= $limit) throw new RuntimeException('The maximum Transport booking changes for this cycle has been reached.');
            return TransportBookingChangeRequest::create([
                'booking_id' => $booking->id,
                'requested_by' => $user->id,
                'old_route_id' => $booking->application->route_id,
                'old_stop_id' => $booking->application->stop_id,
                'new_route_id' => $attributes['new_route_id'],
                'new_stop_id' => $attributes['new_stop_id'],
                'reason' => $attributes['reason'] ?? null,
                'status' => 'pending',
            ]);
        });
    }

    public function approve(User $user, TransportBookingChangeRequest $change): TransportBookingChangeRequest
    {
        return $this->database->transaction(function () use ($user, $change): TransportBookingChangeRequest {
            $change = TransportBookingChangeRequest::query()->with('booking.application.bookingCycle')->lockForUpdate()->findOrFail($change->id);
            if ($change->status !== 'pending') throw new RuntimeException('This Transport change request is no longer pending.');
            $application = $change->booking->application;
            $application->update(['route_id' => $change->new_route_id, 'stop_id' => $change->new_stop_id]);
            $change->update(['status' => 'approved', 'reviewed_by' => $user->id, 'reviewed_at' => now()]);
            return $change->fresh(['booking.application', 'newRoute', 'newStop']);
        });
    }

    public function reject(User $user, TransportBookingChangeRequest $change, string $notes): TransportBookingChangeRequest
    {
        $change->update(['status' => 'rejected', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_notes' => $notes]);
        return $change->fresh();
    }
}
