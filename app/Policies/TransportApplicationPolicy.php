<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TransportApplication;
use App\Models\User;

class TransportApplicationPolicy
{
    public function view(User $user, TransportApplication $application): bool
    {
        return $user->can('transport.booking.view') && ($user->hasAnyRole(['transport_admin', 'transport_manager', 'transport_operator', 'transport_approver', 'transport_auditor']) || $application->student?->person_id === $user->person_id);
    }

    public function update(User $user, TransportApplication $application): bool
    {
        return $user->can('transport.booking.update') && ($user->hasAnyRole(['transport_admin', 'transport_manager']) || $application->student?->person_id === $user->person_id);
    }

    public function approve(User $user, TransportApplication $application): bool
    {
        return $user->can('transport.booking.approve');
    }
}
