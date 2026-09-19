<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BookingCycle;
use App\Models\FeeDue;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Single dashboard for every role (student is a role, not a module).
        // Student context is attached when the account holds the student role.
        $context = [];
        if ($request->user()?->hasRole('student')) {
            $student = StudentProfile::query()->where('person_id', $request->user()->person_id)->first();
            $context = [
                'student' => $student?->load('person'),
                'dues' => $student ? FeeDue::query()->where('student_id', $student->id)->whereIn('status', ['due', 'partially_paid'])->latest('id')->limit(5)->get() : collect(),
                'hostelApplication' => $student?->currentHostelApplication()->latest('id')->first(),
                'transportApplication' => $student?->currentTransportApplications()->latest('id')->first(),
                'hostelOpen' => BookingCycle::query()->hostel()->where('status', 'open')->where('opens_at', '<=', now())->where('closes_at', '>=', now())->exists(),
                'transportOpen' => BookingCycle::query()->transport()->where('status', 'open')->where('opens_at', '<=', now())->where('closes_at', '>=', now())->exists(),
            ];
        }
        return view('dashboard', ['title' => 'Overview', 'pageLabel' => 'Overview'] + $context);
    }
}
