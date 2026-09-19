<?php

declare(strict_types=1);

namespace App\Services\Hall;

use App\Models\HallApprovalFlow;
use App\Models\HallBooking;
use App\Models\User;
use Illuminate\Database\DatabaseManager;
use RuntimeException;
use Spatie\Permission\Models\Role;

class HallApprovalService
{
    public function __construct(private readonly DatabaseManager $database)
    {
    }

    /** @return array<int, string> */
    public function steps(HallBooking $booking): array
    {
        $flow = $booking->approvalFlow;
        if ($flow === null && $booking->approval_flow_id !== null) {
            $flow = HallApprovalFlow::query()->find($booking->approval_flow_id);
        }
        if ($flow === null) {
            $flow = HallApprovalFlow::query()->where('event_type', (string) $booking->event_type)->where('is_active', true)->first()
                ?? HallApprovalFlow::query()->where('event_type', 'general')->where('is_active', true)->first();
        }
        $steps = $flow?->steps ?? ['hall_admin'];

        return array_values(is_array($steps) ? $steps : ['hall_admin']);
    }

    public function nextStep(HallBooking $booking): ?string
    {
        $steps = $this->steps($booking);

        return $steps[(int) $booking->current_step] ?? null;
    }

    public function approve(HallBooking $booking, User $actor, ?string $notes = null): HallBooking
    {
        return $this->database->transaction(function () use ($booking, $actor, $notes): HallBooking {
            $current = HallBooking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($current->status !== 'pending_approval') {
                throw new RuntimeException('Only pending bookings can be approved.');
            }
            $steps = $this->steps($current);
            $stepLabel = $steps[(int) $current->current_step] ?? 'hall_admin';
            if (! $actor->can('halls.approve') && ! $actor->can('halls.manage')) {
                throw new RuntimeException('You are not allowed to approve hall bookings.');
            }
            if (! $actor->can('halls.manage') && ! $actor->hasAnyRole(['hall_admin', 'super_admin', 'system_admin']) && ! $this->actorHasStepRole($actor, $stepLabel)) {
                throw new RuntimeException('This approval step requires the '.$stepLabel.' role.');
            }
            $current->approvals()->create([
                'step_label' => $stepLabel,
                'action' => 'approved',
                'acted_by' => $actor->id,
                'acted_at' => now(),
                'notes' => $notes,
            ]);
            $next = (int) $current->current_step + 1;
            if ($next >= count($steps)) {
                $current->update(['current_step' => $next, 'status' => 'confirmed']);
            } else {
                $current->update(['current_step' => $next]);
            }

            return $current->fresh(['room.hall', 'booker', 'approvalFlow', 'approvals']);
        });
    }

    private function actorHasStepRole(User $actor, string $stepLabel): bool
    {
        // hasRole() throws when the role does not exist — treat unknown step
        // labels as manager-only instead of 500ing.
        if (! Role::query()->where('name', $stepLabel)->where('guard_name', 'web')->exists()) {
            return false;
        }

        return $actor->hasRole($stepLabel);
    }

    public function reject(HallBooking $booking, User $actor, ?string $notes = null): HallBooking
    {
        return $this->database->transaction(function () use ($booking, $actor, $notes): HallBooking {
            $current = HallBooking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($current->status !== 'pending_approval') {
                throw new RuntimeException('Only pending bookings can be rejected.');
            }
            if (! $actor->can('halls.approve') && ! $actor->can('halls.manage')) {
                throw new RuntimeException('You are not allowed to reject hall bookings.');
            }
            $steps = $this->steps($current);
            $stepLabel = $steps[(int) $current->current_step] ?? 'hall_admin';
            $current->approvals()->create([
                'step_label' => $stepLabel,
                'action' => 'rejected',
                'acted_by' => $actor->id,
                'acted_at' => now(),
                'notes' => $notes,
            ]);
            $current->update(['status' => 'rejected']);

            return $current->fresh(['room.hall', 'booker', 'approvalFlow', 'approvals']);
        });
    }
}
