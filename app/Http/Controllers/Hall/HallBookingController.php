<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallAmenity;
use App\Models\HallBooking;
use App\Models\HallRoom;
use App\Services\Hall\HallApprovalService;
use App\Services\Hall\HallBookingService;
use Dompdf\Dompdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class HallBookingController extends Controller
{
    public function __construct(private readonly HallBookingService $bookings, private readonly HallApprovalService $approvals) {}

    public function index(Request $request): View
    {
        $bookings = HallBooking::query()->with(['room.hall', 'booker'])
            ->when(! $request->user()->can('halls.manage'), fn ($query) => $query->where('booker_id', $request->user()->id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('event_type'), fn ($query) => $query->where('event_type', $request->string('event_type')->toString()))
            ->latest('id')->paginate(20)->withQueryString();
        return view('hall.bookings.index', ['bookings' => $bookings, 'status' => $request->string('status')->toString(), 'eventType' => $request->string('event_type')->toString()]);
    }

    public function create(): View
    {
        $rooms = HallRoom::query()->with('hall')->where('status', 'available')->orderBy('name')->get();
        $amenities = HallAmenity::query()->where('is_active', true)->orderBy('name')->get();
        return view('hall.bookings.create', compact('rooms', 'amenities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hall_room_id' => ['required', 'integer', 'exists:hall_rooms,id'],
            'event_type' => ['required', 'in:uni_level,club,department,general'],
            'event_name' => ['required', 'string', 'max:180'],
            'purpose' => ['nullable', 'string'],
            'club_name' => ['nullable', 'string', 'max:180', 'required_if:event_type,club'],
            'department' => ['nullable', 'string', 'max:180', 'required_if:event_type,department'],
            'expected_attendees' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'amenity_ids' => ['nullable', 'array'],
            'amenity_ids.*' => ['integer', 'exists:hall_amenities,id'],
            'notes' => ['nullable', 'string'],
        ]);
        try {
            $booking = $this->bookings->create($data, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['hall_room_id' => $e->getMessage()]);
        }
        return redirect()->route('halls.bookings.show', $booking)->with('status', $booking->status === 'confirmed' ? 'Booking confirmed (university-level auto-approval).' : 'Booking request submitted for approval.');
    }

    public function show(HallBooking $booking): View
    {
        $booking->load(['room.hall', 'booker', 'approvalFlow', 'amenities', 'approvals']);
        $nextStep = $this->approvals->nextStep($booking);
        return view('hall.bookings.show', ['booking' => $booking, 'nextStep' => $nextStep]);
    }

    public function edit(HallBooking $booking): View
    {
        abort_unless($booking->status === 'pending_approval', 403);
        $rooms = HallRoom::query()->with('hall')->where('status', 'available')->orderBy('name')->get();
        $amenities = HallAmenity::query()->where('is_active', true)->orderBy('name')->get();
        $booking->load('amenities');
        return view('hall.bookings.edit', compact('booking', 'rooms', 'amenities'));
    }

    public function update(Request $request, HallBooking $booking): RedirectResponse
    {
        $data = $request->validate([
            'hall_room_id' => ['sometimes', 'integer', 'exists:hall_rooms,id'],
            'event_name' => ['sometimes', 'string', 'max:180'],
            'purpose' => ['nullable', 'string'],
            'club_name' => ['nullable', 'string', 'max:180'],
            'department' => ['nullable', 'string', 'max:180'],
            'expected_attendees' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date', 'after:starts_at'],
            'notes' => ['nullable', 'string'],
        ]);
        try {
            $booking = $this->bookings->update($booking, $data);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['hall_room_id' => $e->getMessage()]);
        }
        return redirect()->route('halls.bookings.show', $booking)->with('status', 'Booking updated.');
    }

    public function destroy(HallBooking $booking): RedirectResponse
    {
        try {
            $this->bookings->destroy($booking);
        } catch (RuntimeException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }
        return redirect()->route('halls.bookings.index')->with('status', 'Booking deleted.');
    }

    public function cancel(Request $request, HallBooking $booking): RedirectResponse
    {
        try {
            $this->bookings->cancel($booking, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }
        return back()->with('status', 'Booking cancelled.');
    }

    public function invoice(HallBooking $booking): View
    {
        $booking->load(['room.hall', 'booker', 'amenities']);
        return view('hall.bookings.invoice', compact('booking'));
    }

    public function printInvoice(HallBooking $booking): View
    {
        $booking->load(['room.hall', 'booker', 'amenities']);
        return view('hall.bookings.invoice', compact('booking'));
    }

    public function invoicePdf(HallBooking $booking): Response
    {
        $booking->load(['room.hall', 'booker', 'amenities']);
        $html = view('hall.bookings.invoice', compact('booking'))->render();
        $pdf = new Dompdf();
        $pdf->loadHtml($html);
        $pdf->render();
        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$booking->reference.'-invoice.pdf"']);
    }

    public function confirmation(HallBooking $booking): View
    {
        $booking->load(['room.hall', 'booker', 'approvalFlow', 'approvals']);
        return view('hall.bookings.confirmation', compact('booking'));
    }

    public function printConfirmation(HallBooking $booking): View
    {
        $booking->load(['room.hall', 'booker', 'approvalFlow', 'approvals']);
        return view('hall.bookings.confirmation', compact('booking'));
    }

    public function confirmationPdf(HallBooking $booking): Response
    {
        $booking->load(['room.hall', 'booker', 'approvalFlow', 'approvals']);
        $html = view('hall.bookings.confirmation', compact('booking'))->render();
        $pdf = new Dompdf();
        $pdf->loadHtml($html);
        $pdf->render();
        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$booking->reference.'-confirmation.pdf"']);
    }

    public function paymentIntent(HallBooking $booking): RedirectResponse
    {
        return back()->with('status', 'Hall bookings are free — no payment is required for booking '.$booking->reference.'.');
    }
}
