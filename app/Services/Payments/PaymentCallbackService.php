<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\PaymentEvent;
use App\Models\PaymentIntent;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PaymentCallbackService
{
    public function __construct(private readonly DatabaseManager $database)
    {
    }

    public function process(Request $request, string $gateway): PaymentEvent
    {
        $payload = $request->json()->all();
        if ($payload === []) {
            $payload = $request->request->all();
        }
        $this->verifySignature($request, $gateway, $payload);

        $eventId = (string) ($payload['event_id'] ?? $payload['gateway_event_id'] ?? $request->header('Idempotency-Key') ?? '');
        $reference = (string) ($payload['reference'] ?? $payload['payment_reference'] ?? $payload['order_id'] ?? '');
        $status = Str::lower((string) ($payload['status'] ?? ''));
        $eventType = Str::lower((string) ($payload['event_type'] ?? $payload['type'] ?? 'payment.updated'));
        $amount = isset($payload['amount']) && is_numeric($payload['amount']) ? (float) $payload['amount'] : null;

        if ($eventId === '' || $reference === '' || ! in_array($status, ['success', 'succeeded', 'paid', 'failed', 'cancelled', 'refunded'], true)) {
            throw new HttpException(422, 'The payment callback is missing required fields.');
        }

        return $this->database->transaction(function () use ($payload, $gateway, $eventId, $reference, $status, $eventType, $amount): PaymentEvent {
            $existing = PaymentEvent::query()->where('gateway_event_id', $eventId)->first();
            if ($existing !== null) {
                return $existing;
            }

            $intent = PaymentIntent::query()->where('reference', $reference)->lockForUpdate()->first();
            if ($intent === null || ($intent->gateway !== null && $intent->gateway !== $gateway)) {
                throw new HttpException(404, 'Payment intent not found.');
            }
            if ($amount !== null && abs((float) $intent->amount - $amount) > 0.01) {
                throw new HttpException(422, 'Payment amount does not match the payment intent.');
            }

            $normalizedStatus = in_array($status, ['success', 'succeeded', 'paid'], true) ? 'succeeded' : $status;
            $event = PaymentEvent::create([
                'payment_intent_id' => $intent->id,
                'gateway_event_id' => $eventId,
                'event_type' => $eventType,
                'status' => $normalizedStatus,
                'amount' => $amount,
                'payload' => $payload,
                'received_at' => now(),
            ]);
            $intent->update(['status' => $normalizedStatus]);
            $this->reconcileHostelFeeDue($intent, $normalizedStatus, $amount);
            return $event;
        });
    }

    private function reconcileHostelFeeDue(PaymentIntent $intent, string $status, ?float $amount): void
    {
        if (! in_array($intent->purpose_type, ['hostel_fee_due', 'hostel_fee'], true)) {
            return;
        }
        $due = DB::table('fee_dues')->where('id', $intent->purpose_id)->lockForUpdate()->first();
        if ($due === null) {
            throw new HttpException(422, 'The Hostel fee due linked to this payment was not found.');
        }
        $paid = match ($status) {
            'succeeded' => (float) ($due->amount_paid ?? 0) + (float) ($amount ?? $intent->amount),
            'refunded' => max(0, (float) ($due->amount_paid ?? 0) - (float) ($amount ?? $intent->amount)),
            default => (float) ($due->amount_paid ?? 0),
        };
        $dueStatus = $paid <= 0 ? 'due' : ($paid + 0.009 >= (float) $due->amount_due ? 'paid' : 'partial');
        DB::table('fee_dues')->where('id', $due->id)->update(['amount_paid' => $paid, 'status' => $dueStatus, 'updated_at' => now()]);
    }

    private function verifySignature(Request $request, string $gateway, array $payload): void
    {
        $secret = (string) config('services.payment_gateways.'.$gateway.'.webhook_secret', '');
        $provided = (string) $request->header('X-Payment-Signature', '');
        if ($secret === '' || $provided === '') {
            throw new HttpException(401, 'Payment callback signature is not configured.');
        }
        $raw = $request->getContent();
        $expected = hash_hmac('sha256', $raw !== '' ? $raw : json_encode($payload, JSON_THROW_ON_ERROR), $secret);
        if (! hash_equals($expected, $provided)) {
            throw new HttpException(401, 'Invalid payment callback signature.');
        }
    }
}
