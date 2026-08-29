<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\BookingCycle;
use App\Models\HostelAllocation;
use App\Models\HostelApplication;
use App\Models\HostelBed;
use App\Models\StudentProfile;
use Illuminate\View\View;

class HostelDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('hostel.dashboard', [
            'studentCount' => StudentProfile::query()->where('status', 'active')->count(),
            'openCycleCount' => BookingCycle::query()->hostel()->where('status', 'open')->count(),
            'pendingApplications' => HostelApplication::query()->whereIn('status', ['submitted', 'under_review'])->count(),
            'activeAllocations' => HostelAllocation::query()->where('status', 'active')->count(),
            'availableBeds' => HostelBed::query()->where('status', 'available')->count(),
            'cycles' => BookingCycle::query()->hostel()->latest('opens_at')->limit(5)->get(),
            'recentApplications' => HostelApplication::query()->with(['student.person', 'bookingCycle'])->latest('id')->limit(8)->get(),
        ]);
    }
}
