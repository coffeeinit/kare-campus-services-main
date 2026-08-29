<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\PaymentEvent;
use App\Models\PaymentIntent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HostelAdditionalPaymentController extends Controller
{
    public function index(): View
    {
        $payments = PaymentIntent::query()->with('student.person')->whereIn('purpose_type', ['hostel', 'hostel_additional'])->whereIn('status', ['created', 'pending', 'processing', 'failed'])->latest('id')->paginate(30);
        return view('hostel.payments.additional', compact('payments'));
    }

    public function reject(Request $request, PaymentIntent $payment): RedirectResponse
    {
        abort_unless(in_array($payment->purpose_type, ['hostel', 'hostel_additional'], true), 404);
        abort_unless(in_array($payment->status, ['created', 'pending', 'processing'], true), 422, 'Only an unsettled Hostel payment can be rejected.');
        $reason = $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason'];
        DB::transaction(function () use ($payment, $reason, $request): void {
            $locked = PaymentIntent::query()->lockForUpdate()->findOrFail($payment->id);
            $locked->update(['status' => 'failed']);
            PaymentEvent::create(['payment_intent_id' => $locked->id, 'gateway_event_id' => 'manual-reject-'.Str::uuid(), 'event_type' => 'manual_review', 'status' => 'failed', 'amount' => $locked->amount, 'payload' => ['reason' => $reason, 'actor_id' => $request->user()->id], 'received_at' => now()]);
        });
        return back()->with('status', 'Hostel additional payment rejected and audited.');
    }
}
