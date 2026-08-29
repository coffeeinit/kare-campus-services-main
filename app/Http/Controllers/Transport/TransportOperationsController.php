<?php

declare(strict_types=1);

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportApplication;
use App\Models\TransportBooking;
use App\Models\TransportBookingChangeRequest;
use App\Models\TransportBus;
use App\Services\Transport\TransportApplicationService;
use App\Services\Transport\TransportBookingChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransportOperationsController extends Controller
{
    public function applications(): View
    {
        return view('transport.applications.index', ['applications' => TransportApplication::query()->with(['student.person', 'bookingCycle', 'route', 'stop', 'booking.bus'])->latest('id')->paginate(25)]);
    }

    public function show(TransportApplication $application): View
    {
        $this->authorize('view', $application);
        return view('transport.applications.show', ['application' => $application->load(['student.person', 'bookingCycle', 'route', 'stop', 'booking.bus', 'approvalActions'])]);
    }

    public function approve(Request $request, TransportApplication $application, TransportApplicationService $service): RedirectResponse
    {
        $this->authorize('approve', $application);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:2000']]);
        $service->approve($application, $request->user(), $data['review_notes'] ?? null);
        return back()->with('status', 'Transport application approved.');
    }

    public function reject(Request $request, TransportApplication $application, TransportApplicationService $service): RedirectResponse
    {
        $this->authorize('approve', $application);
        $data = $request->validate(['review_notes' => ['required', 'string', 'max:2000']]);
        $service->reject($application, $request->user(), $data['review_notes']);
        return back()->with('status', 'Transport application rejected.');
    }

    public function assignBus(Request $request, TransportBooking $booking): RedirectResponse
    {
        $data = $request->validate(['bus_id' => ['required', 'integer', 'exists:transport_buses,id'], 'seat_number' => ['nullable', 'integer', 'min:1']]);
        $bus = TransportBus::query()->whereKey($data['bus_id'])->where('status', 'active')->firstOrFail();
        $occupied = $bus->bookings()->where('status', 'active')->where('seat_number', $data['seat_number'] ?? 0)->where('id', '<>', $booking->id)->exists();
        abort_if($occupied, 422, 'That seat is already assigned on this bus.');
        $booking->update(['bus_id' => $bus->id, 'seat_number' => $data['seat_number'] ?? null, 'assigned_at' => now(), 'assigned_by' => $request->user()->id]);
        return back()->with('status', 'Transport bus assignment saved.');
    }

    public function changeRequests(): View
    {
        return view('transport.change-requests.index', ['requests' => TransportBookingChangeRequest::query()->with(['booking.application.student.person', 'oldRoute', 'oldStop', 'newRoute', 'newStop'])->latest('id')->paginate(25)]);
    }

    public function requestChange(Request $request, TransportBooking $booking, TransportBookingChangeService $service): RedirectResponse
    {
        $data = $request->validate(['new_route_id' => ['required', 'integer', 'exists:transport_routes,id'], 'new_stop_id' => ['required', 'integer', 'exists:transport_stops,id'], 'reason' => ['nullable', 'string', 'max:500']]);
        $service->request($request->user(), $booking, $data);
        return back()->with('status', 'Transport booking change requested.');
    }

    public function approveChange(Request $request, TransportBookingChangeRequest $change, TransportBookingChangeService $service): RedirectResponse
    {
        $service->approve($request->user(), $change);
        return back()->with('status', 'Transport booking change approved.');
    }

    public function rejectChange(Request $request, TransportBookingChangeRequest $change, TransportBookingChangeService $service): RedirectResponse
    {
        $data = $request->validate(['review_notes' => ['required', 'string', 'max:2000']]);
        $service->reject($request->user(), $change, $data['review_notes']);
        return back()->with('status', 'Transport booking change rejected.');
    }
}
