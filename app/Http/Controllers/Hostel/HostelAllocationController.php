<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelAllocation;
use App\Models\HostelApplication;
use App\Models\HostelBed;
use App\Services\Hostel\HostelAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelAllocationController extends Controller
{
    public function __construct(private readonly HostelAllocationService $allocations)
    {
    }

    public function show(HostelAllocation $allocation): View
    {
        $allocation->load(['application.student.person', 'application.bookingCycle', 'bed.room.hostel']);
        return view('hostel.allocations.show', compact('allocation'));
    }

    public function index(): View
    {
        return view('hostel.allocations.index', [
            'allocations' => HostelAllocation::query()->with(['application.student.person', 'bed.room.hostel'])->latest('id')->paginate(20),
            'beds' => HostelBed::query()->available()->with('room.hostel')->orderBy('room_id')->orderBy('bed_number')->limit(100)->get(),
            'applications' => HostelApplication::query()->whereIn('status', ['approved', 'under_review'])->with(['student.person', 'bookingCycle'])->latest('id')->limit(100)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'application_id' => ['required', 'integer', 'exists:hostel_applications,id'],
            'bed_id' => ['required', 'integer', 'exists:hostel_beds,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);
        $this->allocations->assign(HostelApplication::findOrFail($data['application_id']), (int) $data['bed_id'], $data['starts_at'], $data['ends_at'] ?? null);
        return back()->with('status', 'Hostel bed allocated.');
    }

    public function update(Request $request, HostelAllocation $allocation): RedirectResponse
    {
        $data = $request->validate([
            'bed_id' => ['required', 'integer', 'exists:hostel_beds,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);
        $this->allocations->changeRoom($allocation, (int) $data['bed_id'], $data['starts_at'], $data['ends_at'] ?? null);
        return back()->with('status', 'Hostel room changed and allocation history preserved.');
    }

    public function release(HostelAllocation $allocation): RedirectResponse
    {
        $this->allocations->release($allocation);
        return back()->with('status', 'Hostel allocation released and bed returned to availability.');
    }
}
