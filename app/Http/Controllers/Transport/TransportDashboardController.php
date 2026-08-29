<?php

declare(strict_types=1);

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\BookingCycle;
use App\Models\StudentProfile;
use App\Models\TransportApplication;
use App\Models\TransportBooking;
use App\Models\TransportBus;
use Illuminate\View\View;

class TransportDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('transport.dashboard', [
            'studentCount' => StudentProfile::query()->where('status', 'active')->count(),
            'openCycleCount' => BookingCycle::query()->transport()->where('status', 'open')->count(),
            'pendingApplications' => TransportApplication::query()->whereIn('status', ['submitted', 'under_review'])->count(),
            'activeBookings' => TransportBooking::query()->where('status', 'active')->count(),
            'activeBuses' => TransportBus::query()->where('status', 'active')->count(),
            'cycles' => BookingCycle::query()->transport()->latest('opens_at')->limit(5)->get(),
            'recentApplications' => TransportApplication::query()->with(['student.person', 'bookingCycle', 'route', 'stop'])->latest('id')->limit(8)->get(),
        ]);
    }
}
