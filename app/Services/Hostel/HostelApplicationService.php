<?php

declare(strict_types=1);

namespace App\Services\Hostel;

use App\Models\BookingCycle;
use App\Models\HostelApplication;
use App\Models\HostelApplicationPreference;
use App\Models\HostelChargeType;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;
use RuntimeException;

class HostelApplicationService
{
    public function __construct(private readonly DatabaseManager $database)
    {
    }

    public function createForUser(User $user, array $attributes): HostelApplication
    {
        $student = StudentProfile::query()->where('person_id', $user->person_id)->first();
        if ($student === null) {
            throw new AuthorizationException('The signed-in account is not linked to a student profile.');
        }

        return $this->database->transaction(function () use ($student, $attributes): HostelApplication {
            /** @var BookingCycle $cycle */
            $cycle = BookingCycle::query()
                ->whereKey($attributes['booking_cycle_id'])
                ->where('service_type', 'hostel')
                ->lockForUpdate()
                ->firstOrFail();

            if (! $cycle->isOpen()) {
                throw new RuntimeException('This Hostel booking cycle is not open.');
            }

            if ($cycle->enforce_single_service_choice) {
                $hasChoice = $student->newQuery()
                    ->whereHas('hostelApplications', fn ($query) => $query->where('booking_cycle_id', $cycle->id)->whereIn('status', ['submitted', 'under_review', 'approved']))
                    ->exists();
                if ($hasChoice) {
                    throw new RuntimeException('An active Hostel application already exists for this cycle.');
                }
            }

            $application = HostelApplication::create([
                'student_id' => $student->id,
                'booking_cycle_id' => $cycle->id,
                'reference' => 'HST-'.Str::upper(Str::random(10)),
                'preference' => $attributes['preference'] ?? null,
                'status' => 'submitted',
            ]);
            $this->savePreferenceDetails($application, $attributes);

            return $application;
        });
    }

    public function update(HostelApplication $application, array $attributes): HostelApplication
    {
        return $this->database->transaction(function () use ($application, $attributes): HostelApplication {
            $application = HostelApplication::query()->lockForUpdate()->with('bookingCycle')->findOrFail($application->id);
            if (! in_array($application->status, ['draft', 'submitted', 'under_review'], true)) {
                throw new RuntimeException('This Hostel application can no longer be edited.');
            }
            $cycle = BookingCycle::query()->whereKey($attributes['booking_cycle_id'])->where('service_type', 'hostel')->lockForUpdate()->firstOrFail();
            if (! $cycle->isOpen()) {
                throw new RuntimeException('This Hostel booking cycle is not open.');
            }
            $application->update(['booking_cycle_id' => $cycle->id, 'preference' => $attributes['preference'] ?? null]);
            $this->savePreferenceDetails($application, $attributes);
            return $application->fresh(['student.person', 'bookingCycle', 'allocation.bed.room.hostel', 'preferenceDetails']);
        });
    }

    private function savePreferenceDetails(HostelApplication $application, array $attributes): void
    {
        $hostelId = isset($attributes['hostel_id']) ? (int) $attributes['hostel_id'] : null;
        $amount = HostelChargeType::query()->where('is_active', true)->where(function ($query) use ($hostelId): void {
            $query->whereNull('hostel_id');
            if ($hostelId !== null) {
                $query->orWhere('hostel_id', $hostelId);
            }
        })->where(function ($query) use ($attributes): void {
            $query->where(function ($inner) use ($attributes): void {
                $inner->where('category', 'room')->where('room_type', $attributes['room_type'] ?? null);
            })->orWhere(function ($inner) use ($attributes): void {
                $inner->where('category', 'bed')->where('bed_type', $attributes['bed_type'] ?? null);
            })->orWhere(function ($inner) use ($attributes): void {
                $inner->where('category', 'mess')->where('name', $attributes['mess_type'] ?? null);
            });
        })->sum('amount');

        HostelApplicationPreference::updateOrCreate(['application_id' => $application->id], [
            'semester_year' => $attributes['semester_year'] ?? null,
            'bed_type' => $attributes['bed_type'] ?? null,
            'room_type' => $attributes['room_type'] ?? null,
            'hostel_id' => $hostelId,
            'food_diet' => $attributes['food_diet'] ?? null,
            'mess_type' => $attributes['mess_type'] ?? null,
            'payable_amount' => $amount,
        ]);
    }

    public function createPaymentIntent(HostelApplication $application): \App\Models\PaymentIntent
    {
        return $this->database->transaction(function () use ($application): \App\Models\PaymentIntent {
            $application = HostelApplication::query()->with('preferenceDetails')->lockForUpdate()->findOrFail($application->id);
            if (! in_array($application->status, ['submitted', 'approved'], true)) {
                throw new RuntimeException('Only submitted or approved Hostel applications can start payment.');
            }
            $periodId = \DB::table('academic_periods')->where('is_current', true)->value('id');
            $amount = (float) ($application->preferenceDetails?->payable_amount ?? 0);
            if (! $periodId || $amount <= 0) {
                throw new RuntimeException('A configured payable Hostel amount is required before payment.');
            }
            $existing = \App\Models\PaymentIntent::query()->where('purpose_type', 'hostel_application')->where('purpose_id', $application->id)->whereIn('status', ['created', 'pending'])->latest('id')->first();
            if ($existing) {
                return $existing;
            }
            return \App\Models\PaymentIntent::create(['student_id' => $application->student_id, 'academic_period_id' => $periodId, 'reference' => 'HST-PAY-'.Str::upper(Str::random(12)), 'amount' => $amount, 'currency' => 'INR', 'purpose_type' => 'hostel_application', 'purpose_id' => $application->id, 'status' => 'created', 'gateway' => 'billdesk']);
        });
    }

    public function submit(HostelApplication $application): HostelApplication
    {
        return $this->database->transaction(function () use ($application): HostelApplication {
            $application = HostelApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (! in_array($application->status, ['draft', 'submitted', 'under_review'], true)) {
                throw new RuntimeException('This Hostel application cannot be submitted.');
            }
            $application->update(['status' => 'submitted']);
            return $application->fresh();
        });
    }

    public function approve(HostelApplication $application, ?string $reviewNotes = null): HostelApplication
    {
        return $this->database->transaction(function () use ($application, $reviewNotes): HostelApplication {
            $application = HostelApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (! in_array($application->status, ['submitted', 'under_review'], true)) {
                throw new RuntimeException('Only submitted or under-review applications can be approved.');
            }
            $application->update(['status' => 'approved', 'review_notes' => $reviewNotes]);
            return $application->fresh();
        });
    }

    public function cancel(HostelApplication $application): HostelApplication
    {
        return $this->database->transaction(function () use ($application): HostelApplication {
            $application = HostelApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (in_array($application->status, ['cancelled', 'rejected'], true)) {
                return $application;
            }
            $application->update(['status' => 'cancelled']);
            return $application->fresh();
        });
    }
}
