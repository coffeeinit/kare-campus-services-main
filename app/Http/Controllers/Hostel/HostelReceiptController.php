<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\PaymentIntent;
use App\Models\Receipt;
use App\Models\StudentProfile;
use App\Services\Hostel\HostelReceiptService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HostelReceiptController extends Controller
{
    public function __construct(private readonly HostelReceiptService $receipts) {}

    public function index(Request $request): View
    {
        $payments = PaymentIntent::query()->with(['student.person', 'receipt'])->whereIn('purpose_type', ['hostel_application', 'hostel', 'hostel_additional'])->whereIn('status', ['paid', 'success', 'completed'])->when(! $request->user()->can('payments.reconcile'), fn ($query) => $query->where('student_id', StudentProfile::query()->where('person_id', $request->user()->person_id)->value('id')))->latest('id')->paginate(30)->withQueryString();
        return view('hostel.payments.receipts', compact('payments'));
    }

    public function show(Request $request, PaymentIntent $payment): View
    {
        $this->authorizePayment($request, $payment);
        $receipt = $this->receipts->issue($payment);
        return view('hostel.payments.receipt', compact('receipt'));
    }

    public function print(Request $request, Receipt $receipt): View
    {
        $this->authorizePayment($request, $receipt->paymentIntent);
        return view('hostel.payments.receipt', compact('receipt'));
    }

    public function pdf(Request $request, Receipt $receipt): Response
    {
        $this->authorizePayment($request, $receipt->paymentIntent);
        return response($this->receipts->renderPdf($receipt), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$receipt->receipt_number.'.pdf"']);
    }

    private function authorizePayment(Request $request, PaymentIntent $payment): void
    {
        abort_unless(in_array($payment->purpose_type, ['hostel_application', 'hostel', 'hostel_additional'], true), 404);
        if (! $request->user()->can('payments.reconcile')) {
            abort_unless($payment->student_id === StudentProfile::query()->where('person_id', $request->user()->person_id)->value('id'), 403);
        }
    }
}
