<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallBooking;
use App\Models\PaymentIntent;
use App\Models\Receipt;
use Dompdf\Dompdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HallPaymentController extends Controller
{
    public function index(): View
    {
        // Free-booking model: hall payments are informational. Gateway intents
        // (if any) are listed, plus confirmed bookings as the free ledger.
        $payments = PaymentIntent::query()->with(['receipt'])->where('purpose_type', 'hall_booking')->latest('id')->paginate(20);
        $bookings = HallBooking::query()->with(['room.hall', 'booker'])->where('status', 'confirmed')->latest('id')->paginate(20, ['*'], 'bookings_page');
        return view('hall.payments.index', compact('payments', 'bookings'));
    }

    public function show(PaymentIntent $payment): View
    {
        abort_unless($payment->purpose_type === 'hall_booking', 404);
        return view('hall.payments.show', compact('payment'));
    }

    public function receipt(PaymentIntent $payment): View
    {
        abort_unless($payment->purpose_type === 'hall_booking', 404);
        $payment->load('receipt');
        return view('hall.payments.show', compact('payment'));
    }

    public function printReceipt(Receipt $payment): View
    {
        return view('hall.payments.show', ['payment' => $payment->paymentIntent, 'receipt' => $payment]);
    }

    public function receiptPdf(Receipt $payment): Response
    {
        $html = view('hall.payments.show', ['payment' => $payment->paymentIntent, 'receipt' => $payment])->render();
        $pdf = new Dompdf();
        $pdf->loadHtml($html);
        $pdf->render();
        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="hall-receipt-'.$payment->id.'.pdf"']);
    }
}
