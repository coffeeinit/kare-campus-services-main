<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\BookingCycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelCycleController extends Controller
{
    public function index(): View
    {
        return view('hostel.cycles.index', [
            'cycles' => BookingCycle::query()->hostel()->with('academicPeriod')->latest('opens_at')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('hostel.cycles.create', ['periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'name' => ['required', 'string', 'max:160'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
        ]);
        BookingCycle::create($data + ['service_type' => 'hostel', 'status' => 'draft']);
        return to_route('hostel.cycles.index')->with('status', 'Hostel booking cycle created.');
    }

    public function edit(BookingCycle $cycle): View
    {
        abort_unless($cycle->service_type === 'hostel', 404);
        return view('hostel.cycles.edit', ['cycle' => $cycle, 'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get()]);
    }

    public function update(Request $request, BookingCycle $cycle): RedirectResponse
    {
        abort_unless($cycle->service_type === 'hostel', 404);
        $data = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'name' => ['required', 'string', 'max:160'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
        ]);
        $cycle->update($data);
        return to_route('hostel.cycles.index')->with('status', 'Hostel booking cycle updated.');
    }

    public function open(BookingCycle $cycle): RedirectResponse
    {
        abort_unless($cycle->service_type === 'hostel', 404);
        $cycle->update(['status' => 'open']);
        return back()->with('status', 'Hostel booking cycle opened.');
    }

    public function close(BookingCycle $cycle): RedirectResponse
    {
        abort_unless($cycle->service_type === 'hostel', 404);
        $cycle->update(['status' => 'closed']);
        return back()->with('status', 'Hostel booking cycle closed.');
    }
}
