<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FeeDue;
use App\Models\FeeRefund;
use App\Models\PaymentEvent;
use App\Models\PaymentIntent;
use App\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeesPortalController extends Controller
{
    public function myDues(Request $request): View
    {
        $student = StudentProfile::query()->where('person_id', $request->user()->person_id)->firstOrFail();
        return view('finance.student.dues', ['student' => $student->load('person'), 'dues' => FeeDue::query()->with(['feeHead', 'academicPeriod'])->where('student_id', $student->id)->latest('id')->paginate(30)->withQueryString()]);
    }

    public function myPayments(Request $request): View
    {
        $studentId = StudentProfile::query()->where('person_id', $request->user()->person_id)->value('id');
        return view('finance.student.payments', ['payments' => PaymentIntent::query()->with('receipt')->where('student_id', $studentId)->latest('id')->paginate(30)->withQueryString()]);
    }

    public function myPayment(Request $request, PaymentIntent $payment): View
    {
        $studentId = StudentProfile::query()->where('person_id', $request->user()->person_id)->value('id');
        abort_unless($payment->student_id === $studentId, 403);
        return view('finance.transactions.show', ['transaction' => $payment->load(['student.person', 'events', 'receipt'])]);
    }

    public function updateDueStatus(Request $request, FeeDue $due): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:due,partially_paid,paid,cancelled'], 'amount_paid' => ['required', 'numeric', 'min:0', 'lte:'.$due->amount_due]]);
        $status = $data['status'];
        if ((float) $data['amount_paid'] >= (float) $due->amount_due) {
            $status = 'paid';
        } elseif ((float) $data['amount_paid'] > 0 && $status === 'paid') {
            $status = 'partially_paid';
        } elseif ((float) $data['amount_paid'] === 0.0 && $status === 'partially_paid') {
            $status = 'due';
        }
        $due->update(['amount_paid' => $data['amount_paid'], 'status' => $status]);
        return back()->with('status', 'Fee due status updated.');
    }

    public function dues(Request $request): View
    {
        $dues = FeeDue::query()->with(['student.person', 'feeHead', 'academicPeriod'])->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))->when($request->filled('source_type'), fn ($query) => $query->where('source_type', $request->string('source_type')->toString()))->latest('id')->paginate(30)->withQueryString();
        return view('finance.dues.index', compact('dues'));
    }

    public function studentFees(StudentProfile $student): View
    {
        return view('finance.students.fees', ['student' => $student->load('person'), 'dues' => FeeDue::query()->with(['feeHead', 'academicPeriod'])->where('student_id', $student->id)->latest('id')->get(), 'payments' => PaymentIntent::query()->where('student_id', $student->id)->latest('id')->get()]);
    }

    public function transactions(Request $request): View
    {
        $transactions = PaymentIntent::query()->with(['student.person', 'receipt'])->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))->when($request->filled('purpose_type'), fn ($query) => $query->where('purpose_type', $request->string('purpose_type')->toString()))->latest('id')->paginate(30)->withQueryString();
        return view('finance.transactions.index', compact('transactions'));
    }

    public function transaction(PaymentIntent $transaction): View
    {
        return view('finance.transactions.show', ['transaction' => $transaction->load(['student.person', 'events', 'receipt'])]);
    }

    public function reconciliation(Request $request): View
    {
        $events = PaymentEvent::query()->with('paymentIntent.student.person')->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))->latest('id')->paginate(30)->withQueryString();
        return view('finance.reconciliation.index', compact('events'));
    }

    public function reconciliationShow(PaymentEvent $event): View
    {
        return view('finance.reconciliation.show', ['event' => $event->load('paymentIntent.student.person')]);
    }

    public function retryReconciliation(PaymentEvent $event): RedirectResponse
    {
        abort_unless(in_array($event->status, ['failed', 'pending', 'manual_review'], true), 422, 'Only unresolved payment events can be retried.');
        $event->update(['status' => 'retry_requested']);
        return back()->with('status', 'Payment reconciliation retry requested.');
    }

    public function refunds(Request $request): View
    {
        return view('finance.refunds.index', ['refunds' => FeeRefund::query()->with(['student.person', 'paymentIntent', 'requestedBy', 'reviewedBy'])->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))->latest('id')->paginate(30)->withQueryString()]);
    }

    public function requestRefund(Request $request): RedirectResponse
    {
        $data = $request->validate(['payment_intent_id' => ['required', 'integer', 'exists:payment_intents,id'], 'amount' => ['required', 'numeric', 'min:0.01'], 'reason' => ['required', 'string', 'max:500']]);
        $payment = PaymentIntent::query()->findOrFail($data['payment_intent_id']);
        abort_unless(in_array($payment->status, ['paid', 'success', 'completed'], true), 422, 'Only completed payments can be refunded.');
        FeeRefund::create(['payment_intent_id' => $payment->id, 'student_id' => $payment->student_id, 'amount' => $data['amount'], 'reason' => $data['reason'], 'requested_by' => $request->user()->id, 'status' => 'requested']);
        return back()->with('status', 'Refund request created.');
    }
}
