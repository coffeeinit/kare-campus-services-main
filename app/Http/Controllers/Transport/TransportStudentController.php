<?php

declare(strict_types=1);

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\BookingCycle;
use App\Models\TransportApplication;
use App\Models\TransportRoute;
use App\Services\Transport\TransportApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransportStudentController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->person?->studentProfile;
        return view('transport.student.index', [
            'applications' => $student?->transportApplications()->with(['bookingCycle', 'route', 'stop', 'booking.bus'])->latest('id')->get() ?? collect(),
            'cycles' => BookingCycle::query()->transport()->where('status', 'open')->orderBy('opens_at')->get(),
        ]);
    }

    public function profile(Request $request): View
    {
        $student = $request->user()->person?->studentProfile;
        abort_unless($student !== null, 403, 'A student profile is required.');
        return view('transport.student.profile', ['student' => $student->load('person')]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $student = $request->user()->person?->studentProfile;
        abort_unless($student !== null, 403, 'A student profile is required.');
        $data = $request->validate([
            'mobile' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'joining_year' => ['required', 'integer', 'min:1950', 'max:2100'],
            'current_year' => ['required', 'integer', 'min:1', 'max:10'],
        ]);
        $student->person()->update(['mobile' => $data['mobile'], 'email' => $data['email']]);
        $student->update(['joining_year' => $data['joining_year'], 'current_year' => $data['current_year']]);
        return to_route('student.transport.profile.edit')->with('status', 'Transport student details updated.');
    }

    public function create(Request $request, BookingCycle $cycle): View
    {
        abort_unless($cycle->service_type === 'transport' && $cycle->isOpen(), 404);
        return view('transport.student.create', ['cycle' => $cycle, 'routes' => TransportRoute::query()->where('is_active', true)->with('stops.stop')->orderBy('name')->get()]);
    }

    public function store(Request $request, TransportApplicationService $service): RedirectResponse
    {
        $data = $request->validate(['booking_cycle_id' => ['required', 'integer', 'exists:booking_cycles,id'], 'route_id' => ['required', 'integer', 'exists:transport_routes,id'], 'stop_id' => ['required', 'integer', 'exists:transport_stops,id']]);
        $application = $service->createForUser($request->user(), $data);
        return to_route('student.transport.applications.show', $application)->with('status', 'Transport application submitted.');
    }

    public function show(Request $request, TransportApplication $application): View
    {
        $this->authorize('view', $application);
        return view('transport.student.show', ['application' => $application->load(['bookingCycle', 'route', 'stop', 'booking.bus', 'approvalActions'])]);
    }

    public function pay(Request $request, TransportApplication $application, TransportApplicationService $service): RedirectResponse
    {
        $this->authorize('view', $application);
        $intent = $service->createPaymentIntent($application);
        return to_route('payments.show', ['payment' => $intent])->with('status', 'Transport payment intent created.');
    }

    public function cancel(Request $request, TransportApplication $application, TransportApplicationService $service): RedirectResponse
    {
        $this->authorize('update', $application);
        $service->cancel($application, $request->user());
        return to_route('student.transport.applications.index')->with('status', 'Transport application cancelled.');
    }
}
