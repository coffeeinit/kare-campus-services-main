<?php

declare(strict_types=1);

namespace App\Services\Transport;

use App\Models\BookingCycle;
use App\Models\PaymentIntent;
use App\Models\StudentProfile;
use App\Models\TransportApplication;
use App\Models\TransportApprovalAction;
use App\Models\TransportBooking;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;
use RuntimeException;

class TransportApplicationService
{
    public function __construct(private readonly DatabaseManager $database)
    {
    }

    public function createForUser(User $user, array $attributes): TransportApplication
    {
        $student = StudentProfile::query()->where('person_id', $user->person_id)->first();
        if ($student === null) {
            throw new AuthorizationException('The signed-in account is not linked to a student profile.');
        }

        return $this->database->transaction(function () use ($student, $attributes, $user): TransportApplication {
            $cycle = BookingCycle::query()->whereKey($attributes['booking_cycle_id'])->transport()->lockForUpdate()->firstOrFail();
            if (! $cycle->isOpen()) {
                throw new RuntimeException('This Transport booking cycle is not open.');
            }
            $active = $student->transportApplications()->where('booking_cycle_id', $cycle->id)->whereIn('status', ['submitted', 'under_review', 'approved'])->exists();
            if ($active) {
                throw new RuntimeException('An active Transport application already exists for this cycle.');
            }
            $application = TransportApplication::create([
                'student_id' => $student->id,
                'booking_cycle_id' => $cycle->id,
                'route_id' => $attributes['route_id'],
                'stop_id' => $attributes['stop_id'],
                'reference' => 'TRN-'.Str::upper(Str::random(10)),
                'status' => 'submitted',
            ]);
            $this->recordAction($application, $user->id, 'submitted', null, 'submitted', null);
            return $application->fresh(['student.person', 'bookingCycle', 'route', 'stop']);
        });
    }

    public function createPaymentIntent(TransportApplication $application): PaymentIntent
    {
        return $this->database->transaction(function () use ($application): PaymentIntent {
            $application = TransportApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (! in_array($application->status, ['submitted', 'approved'], true)) {
                throw new RuntimeException('Only submitted or approved Transport applications can start payment.');
            }
            $periodId = \DB::table('academic_periods')->where('is_current', true)->value('id');
            $fare = (float) (\DB::table('transport_route_stops')->where('route_id', $application->route_id)->where('stop_id', $application->stop_id)->value('fare') ?? 0);
            if (! $periodId || $fare <= 0) {
                throw new RuntimeException('A configured Transport fare is required before payment.');
            }
            $existing = PaymentIntent::query()->where('purpose_type', 'transport_application')->where('purpose_id', $application->id)->whereIn('status', ['created', 'pending'])->latest('id')->first();
            return $existing ?? PaymentIntent::create([
                'student_id' => $application->student_id,
                'academic_period_id' => $periodId,
                'reference' => 'TRN-PAY-'.Str::upper(Str::random(12)),
                'amount' => $fare,
                'currency' => 'INR',
                'purpose_type' => 'transport_application',
                'purpose_id' => $application->id,
                'status' => 'created',
                'gateway' => 'billdesk',
            ]);
        });
    }

    public function approve(TransportApplication $application, User $actor, ?string $notes = null): TransportApplication
    {
        return $this->database->transaction(function () use ($application, $actor, $notes): TransportApplication {
            $application = TransportApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (! in_array($application->status, ['submitted', 'under_review'], true)) {
                throw new RuntimeException('Only submitted or under-review Transport applications can be approved.');
            }
            $from = $application->status;
            $application->update(['status' => 'approved', 'review_notes' => $notes]);
            $this->recordAction($application, $actor->id, 'approved', $from, 'approved', $notes);
            TransportBooking::query()->firstOrCreate(['application_id' => $application->id], ['status' => 'active', 'starts_at' => now()]);
            return $application->fresh(['booking', 'route', 'stop']);
        });
    }

    public function reject(TransportApplication $application, User $actor, string $notes): TransportApplication
    {
        return $this->database->transaction(function () use ($application, $actor, $notes): TransportApplication {
            $application = TransportApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (! in_array($application->status, ['submitted', 'under_review'], true)) {
                throw new RuntimeException('Only submitted or under-review Transport applications can be rejected.');
            }
            $from = $application->status;
            $application->update(['status' => 'rejected', 'review_notes' => $notes]);
            $this->recordAction($application, $actor->id, 'rejected', $from, 'rejected', $notes);
            return $application->fresh();
        });
    }

    public function cancel(TransportApplication $application, User $actor): TransportApplication
    {
        return $this->database->transaction(function () use ($application, $actor): TransportApplication {
            $application = TransportApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (in_array($application->status, ['cancelled', 'rejected'], true)) return $application;
            $from = $application->status;
            $application->update(['status' => 'cancelled']);
            $this->recordAction($application, $actor->id, 'cancelled', $from, 'cancelled', null);
            $application->booking()->whereIn('status', ['active', 'pending'])->update(['status' => 'cancelled', 'ends_at' => now()]);
            return $application->fresh();
        });
    }

    private function recordAction(TransportApplication $application, ?int $actorId, string $action, ?string $from, string $to, ?string $notes): void
    {
        TransportApprovalAction::create(['application_id' => $application->id, 'actor_id' => $actorId, 'action' => $action, 'from_status' => $from, 'to_status' => $to, 'notes' => $notes]);
    }
}
