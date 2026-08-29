<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelApplication;
use App\Models\User;

class HostelApplicationPolicy
{
    public function view(User $user, HostelApplication $application): bool
    {
        if ($user->can('hostel.booking.approve') || $user->can('hostel.booking.view')) {
            return true;
        }

        return $user->person_id !== null
            && $application->student?->person_id === $user->person_id;
    }

    public function update(User $user, HostelApplication $application): bool
    {
        return $user->can('hostel.booking.create')
            && $user->person_id !== null
            && $application->student?->person_id === $user->person_id
            && in_array($application->status, ['draft', 'submitted', 'under_review'], true);
    }

    public function submit(User $user, HostelApplication $application): bool
    {
        return $this->update($user, $application);
    }

    public function cancel(User $user, HostelApplication $application): bool
    {
        return $user->can('hostel.booking.create')
            && $user->person_id !== null
            && $application->student?->person_id === $user->person_id
            && in_array($application->status, ['draft', 'submitted', 'under_review'], true);
    }

    public function approve(User $user): bool
    {
        return $user->can('hostel.booking.approve');
    }
}
