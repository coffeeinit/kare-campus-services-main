<?php

declare(strict_types=1);

namespace App\Services\Navigation;

use App\Models\BookingCycle;
use App\Models\StudentProfile;
use Illuminate\Http\Request;

class StudentNavigationService
{
    public function for(Request $request): array
    {
        $student = StudentProfile::query()->where('person_id', $request->user()?->person_id)->first();
        if ($student === null) return ['hostelActive' => false, 'transportActive' => false, 'hostelOpen' => false, 'transportOpen' => false];
        return [
            'hostelActive' => $student->currentHostelApplication()->exists(),
            'transportActive' => $student->currentTransportApplications()->exists(),
            'hostelOpen' => BookingCycle::query()->hostel()->where('status', 'open')->where('opens_at', '<=', now())->where('closes_at', '>=', now())->exists(),
            'transportOpen' => BookingCycle::query()->transport()->where('status', 'open')->where('opens_at', '<=', now())->where('closes_at', '>=', now())->exists(),
        ];
    }
}
