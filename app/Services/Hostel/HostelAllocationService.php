<?php

declare(strict_types=1);

namespace App\Services\Hostel;

use App\Models\HostelAllocation;
use App\Models\HostelApplication;
use App\Models\HostelBed;
use Illuminate\Database\DatabaseManager;
use RuntimeException;

class HostelAllocationService
{
    public function __construct(private readonly DatabaseManager $database)
    {
    }

    public function assign(HostelApplication $application, int $bedId, string $startsAt, ?string $endsAt = null): HostelAllocation
    {
        return $this->database->transaction(function () use ($application, $bedId, $startsAt, $endsAt): HostelAllocation {
            $application = HostelApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (! in_array($application->status, ['approved', 'under_review'], true)) {
                throw new RuntimeException('Only approved or under-review applications can be allocated.');
            }

            $bed = HostelBed::query()->lockForUpdate()->findOrFail($bedId);
            if ($bed->status !== 'available') {
                throw new RuntimeException('The selected bed is not available.');
            }

            $hasActiveAllocation = HostelAllocation::query()
                ->where('bed_id', $bed->id)
                ->where('status', 'active')
                ->where(function ($query) use ($startsAt): void {
                    $query->whereNull('ends_at')->orWhere('ends_at', '>', $startsAt);
                })
                ->exists();
            if ($hasActiveAllocation) {
                throw new RuntimeException('The selected bed is already allocated.');
            }

            $allocation = HostelAllocation::create([
                'application_id' => $application->id,
                'bed_id' => $bed->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'active',
            ]);
            $bed->update(['status' => 'allocated']);
            $application->update(['status' => 'approved']);

            return $allocation->fresh(['bed.room.hostel', 'application.student.person']);
        });
    }

    public function changeRoom(HostelAllocation $allocation, int $targetBedId, string $startsAt, ?string $endsAt = null): HostelAllocation
    {
        return $this->database->transaction(function () use ($allocation, $targetBedId, $startsAt, $endsAt): HostelAllocation {
            $current = HostelAllocation::query()->lockForUpdate()->with('application')->findOrFail($allocation->id);
            if ($current->status !== 'active') {
                throw new RuntimeException('Only active allocations can be changed.');
            }
            if ((int) $current->bed_id === $targetBedId) {
                throw new RuntimeException('The replacement bed must be different.');
            }

            $targetBed = HostelBed::query()->lockForUpdate()->findOrFail($targetBedId);
            if ($targetBed->status !== 'available') {
                throw new RuntimeException('The replacement bed is not available.');
            }

            $overlap = HostelAllocation::query()
                ->where('bed_id', $targetBed->id)
                ->where('status', 'active')
                ->where(function ($query) use ($startsAt): void {
                    $query->whereNull('ends_at')->orWhere('ends_at', '>', $startsAt);
                })
                ->exists();
            if ($overlap) {
                throw new RuntimeException('The replacement bed is already allocated.');
            }

            $current->update(['status' => 'released', 'ends_at' => now()]);
            $current->bed()->update(['status' => 'available']);
            $replacement = HostelAllocation::create([
                'application_id' => $current->application_id,
                'bed_id' => $targetBed->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'active',
            ]);
            $targetBed->update(['status' => 'allocated']);
            return $replacement->fresh(['bed.room.hostel', 'application.student.person']);
        });
    }

    public function release(HostelAllocation $allocation): HostelAllocation
    {
        return $this->database->transaction(function () use ($allocation): HostelAllocation {
            $allocation = HostelAllocation::query()->lockForUpdate()->findOrFail($allocation->id);
            if ($allocation->status !== 'active') {
                return $allocation;
            }
            $allocation->update(['status' => 'released', 'ends_at' => now()]);
            $allocation->bed()->update(['status' => 'available']);
            return $allocation->fresh();
        });
    }
}
