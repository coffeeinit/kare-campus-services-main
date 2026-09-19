<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallBooking;
use App\Models\PaymentIntent;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HallPaymentReconciliationController extends Controller
{
    public function index(): View
    {
        // Free-booking model: nothing to reconcile. Show hall gateway intents
        // (expected empty) alongside confirmed free bookings for the record.
        $payments = PaymentIntent::query()->where('purpose_type', 'hall_booking')->latest('id')->paginate(20);
        $bookings = HallBooking::query()->with(['room.hall', 'booker'])->where('status', 'confirmed')->latest('id')->paginate(20, ['*'], 'bookings_page');
        return view('hall.master.payments_reconciliation', compact('payments', 'bookings'));
    }

    public function reconcile(PaymentIntent $payment): RedirectResponse
    {
        abort_unless($payment->purpose_type === 'hall_booking', 404);
        return back()->with('status', 'Hall bookings are free — no reconciliation is required.');
    }
}

