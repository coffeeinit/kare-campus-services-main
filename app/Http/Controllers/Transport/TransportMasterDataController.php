<?php

declare(strict_types=1);

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\BookingCycle;
use App\Models\Institution;
use App\Models\TransportBus;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportStop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransportMasterDataController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('transport.master.buses.index');
    }

    public function buses(): View
    {
        return view('transport.master.buses', [
            'buses' => TransportBus::query()->latest('id')->paginate(20),
            'institutions' => Institution::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function stops(): View
    {
        return view('transport.master.stops', [
            'stops' => TransportStop::query()->latest('id')->paginate(20),
        ]);
    }

    public function routes(): View
    {
        return view('transport.master.routes', [
            'routes' => TransportRoute::query()->with('stops.stop')->latest('id')->paginate(20),
            'stops' => TransportStop::query()->orderBy('name')->get(),
            'institutions' => Institution::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function cycles(): View
    {
        return view('transport.master.cycles', [
            'cycles' => BookingCycle::query()->transport()->latest('opens_at')->paginate(20),
            'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get(),
        ]);
    }

    public function storeBus(Request $request): RedirectResponse
    {
        $data = $request->validate(['institution_id' => ['required', 'integer', 'exists:institutions,id'], 'registration_number' => ['required', 'string', 'max:60'], 'name' => ['nullable', 'string', 'max:120'], 'capacity' => ['required', 'integer', 'min:1', 'max:200'], 'driver_name' => ['nullable', 'string', 'max:180'], 'driver_phone' => ['nullable', 'string', 'max:30']]);
        TransportBus::create($data + ['status' => 'active']);
        return back()->with('status', 'Transport bus created.');
    }

    public function storeStop(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:60'], 'name' => ['required', 'string', 'max:180'], 'latitude' => ['nullable', 'string', 'max:30'], 'longitude' => ['nullable', 'string', 'max:30']]);
        TransportStop::create($data + ['is_active' => true]);
        return back()->with('status', 'Transport stop created.');
    }

    public function storeRoute(Request $request): RedirectResponse
    {
        $data = $request->validate(['institution_id' => ['required', 'integer', 'exists:institutions,id'], 'code' => ['required', 'string', 'max:60'], 'name' => ['required', 'string', 'max:180'], 'direction' => ['nullable', 'string', 'max:30'], 'departure_time' => ['nullable', 'date_format:H:i'], 'return_time' => ['nullable', 'date_format:H:i']]);
        $route = TransportRoute::create($data + ['is_active' => true]);
        foreach ($request->input('stops', []) as $sequence => $stop) {
            if (! isset($stop['stop_id'])) continue;
            TransportRouteStop::create(['route_id' => $route->id, 'stop_id' => $stop['stop_id'], 'sequence' => $sequence + 1, 'fare' => $stop['fare'] ?? null]);
        }
        return back()->with('status', 'Transport route created.');
    }

    public function storeCycle(Request $request): RedirectResponse
    {
        $data = $request->validate(['academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'], 'name' => ['required', 'string', 'max:180'], 'opens_at' => ['required', 'date'], 'closes_at' => ['required', 'date', 'after:opens_at'], 'enforce_single_service_choice' => ['boolean']]);
        $cycle = BookingCycle::create($data + ['service_type' => 'transport', 'status' => 'draft']);
        $cycle->transportRegistrationConfig()->create(['is_enabled' => true]);
        return back()->with('status', 'Transport booking cycle created.');
    }

    public function updateBus(Request $request, TransportBus $bus): RedirectResponse
    {
        $data = $request->validate(['registration_number' => ['required', 'string', 'max:60'], 'name' => ['nullable', 'string', 'max:120'], 'capacity' => ['required', 'integer', 'min:1', 'max:200'], 'status' => ['required', 'in:active,inactive,maintenance'], 'driver_name' => ['nullable', 'string', 'max:180'], 'driver_phone' => ['nullable', 'string', 'max:30']]);
        $bus->update($data);
        return back()->with('status', 'Transport bus updated.');
    }

    public function updateRoute(Request $request, TransportRoute $route): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:180'], 'direction' => ['nullable', 'string', 'max:30'], 'departure_time' => ['nullable', 'date_format:H:i'], 'return_time' => ['nullable', 'date_format:H:i'], 'is_active' => ['boolean']]);
        $route->update($data);
        return back()->with('status', 'Transport route updated.');
    }

    public function openCycle(BookingCycle $cycle): RedirectResponse
    {
        abort_unless($cycle->service_type === 'transport', 404);
        $cycle->update(['status' => 'open']);
        return back()->with('status', 'Transport booking cycle opened.');
    }

    public function closeCycle(BookingCycle $cycle): RedirectResponse
    {
        abort_unless($cycle->service_type === 'transport', 404);
        $cycle->update(['status' => 'closed']);
        return back()->with('status', 'Transport booking cycle closed.');
    }
}
