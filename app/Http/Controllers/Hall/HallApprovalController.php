<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallBooking;
use App\Services\Hall\HallApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class HallApprovalController extends Controller
{
    public function __construct(private readonly HallApprovalService $approvals) {}

    public function index(): View
    {
        $bookings = HallBooking::query()->with(['room.hall', 'booker'])->where('status', 'pending_approval')->latest('id')->paginate(20);
        return view('hall.approvals.index', compact('bookings'));
    }

    public function show(HallBooking $booking): View
    {
        $booking->load(['room.hall', 'booker', 'approvalFlow', 'amenities', 'approvals']);
        $nextStep = $this->approvals->nextStep($booking);
        return view('hall.approvals.show', ['booking' => $booking, 'nextStep' => $nextStep]);
    }

    public function approve(Request $request, HallBooking $booking): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string']]);
        try {
            $booking = $this->approvals->approve($booking, $request->user(), $data['notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }
        return back()->with('status', $booking->status === 'confirmed' ? 'Booking confirmed.' : 'Approval recorded. Moved to the next stage.');
    }

    public function reject(Request $request, HallBooking $booking): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string']]);
        try {
            $this->approvals->reject($booking, $request->user(), $data['notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }
        return back()->with('status', 'Booking rejected.');
    }
}
