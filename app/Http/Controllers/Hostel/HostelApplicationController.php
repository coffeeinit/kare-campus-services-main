<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hostel\StoreHostelApplicationRequest;
use App\Models\BookingCycle;
use App\Models\Hostel;
use App\Models\HostelApplication;
use App\Services\Hostel\HostelApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelApplicationController extends Controller
{
    public function __construct(private readonly HostelApplicationService $applications)
    {
    }

    public function index(Request $request): View
    {
        $applications = HostelApplication::query()
            ->with(['student.person', 'bookingCycle.academicPeriod', 'allocation.bed.room.hostel'])
            ->when($request->user()?->person_id && ! $request->user()->can('hostel.booking.approve'), fn ($query, $personId) => $query->whereHas('student', fn ($studentQuery) => $studentQuery->where('person_id', $personId)))
            ->when($request->string('status')->trim()->isNotEmpty(), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('hostel.applications.index', compact('applications'));
    }

    public function create(): View
    {
        $cycles = BookingCycle::query()->hostel()->where('status', 'open')->orderBy('opens_at')->get();
        $hostels = Hostel::query()->where('is_active', true)->orderBy('name')->get();
        return view('hostel.applications.create', compact('cycles', 'hostels'));
    }

    public function store(StoreHostelApplicationRequest $request): RedirectResponse
    {
        $application = $this->applications->createForUser($request->user(), $request->validated());
        return to_route('student.hostel.applications.show', $application)->with('status', 'Hostel application submitted.');
    }

    public function show(HostelApplication $application): View
    {
        $this->authorize('view', $application);
        $application->load(['student.person', 'bookingCycle.academicPeriod', 'allocation.bed.room.hostel']);
        return view('hostel.applications.show', compact('application'));
    }

    public function edit(HostelApplication $application): View
    {
        $this->authorize('update', $application);
        $cycles = BookingCycle::query()->hostel()->where('status', 'open')->orderBy('opens_at')->get();
        $hostels = Hostel::query()->where('is_active', true)->orderBy('name')->get();
        $application->load('preferenceDetails');
        return view('hostel.applications.edit', compact('application', 'cycles', 'hostels'));
    }

    public function update(Request $request, HostelApplication $application): RedirectResponse
    {
        $this->authorize('update', $application);
        $data = $request->validate(['booking_cycle_id' => ['required', 'integer', 'exists:booking_cycles,id'], 'preference' => ['nullable', 'string', 'max:100'], 'semester_year' => ['nullable', 'string', 'max:40'], 'bed_type' => ['nullable', 'string', 'max:50'], 'room_type' => ['nullable', 'string', 'max:50'], 'hostel_id' => ['nullable', 'integer', 'exists:hostels,id'], 'food_diet' => ['nullable', 'string', 'max:50'], 'mess_type' => ['nullable', 'string', 'max:80']]);
        $this->applications->update($application, $data);
        return to_route('student.hostel.applications.show', $application)->with('status', 'Hostel application updated.');
    }

    public function paymentIntent(HostelApplication $application): RedirectResponse
    {
        $this->authorize('update', $application);
        $payment = $this->applications->createPaymentIntent($application);
        return to_route('hostel.receipts.show', ['payment' => $payment])->with('status', 'Payment intent created. Continue through the configured payment gateway.');
    }

    public function submit(HostelApplication $application): RedirectResponse
    {
        $this->authorize('submit', $application);
        $this->applications->submit($application);
        return back()->with('status', 'Hostel application submitted for review.');
    }

    public function cancel(HostelApplication $application): RedirectResponse
    {
        $this->authorize('cancel', $application);
        $this->applications->cancel($application);
        return back()->with('status', 'Hostel application cancelled.');
    }

    public function approve(Request $request, HostelApplication $application): RedirectResponse
    {
        $this->authorize('approve', $application);
        $this->applications->approve($application, $request->string('review_notes')->trim()->toString() ?: null);
        return back()->with('status', 'Hostel application approved.');
    }

    public function reject(Request $request, HostelApplication $application): RedirectResponse
    {
        $this->authorize('approve', $application);
        $application->update([
            'status' => 'rejected',
            'review_notes' => $request->string('review_notes')->trim()->toString() ?: 'Application rejected by Hostel staff.',
        ]);
        return back()->with('status', 'Hostel application rejected.');
    }
}
