<?php

declare(strict_types=1);

namespace App\Services\Transport;

use App\Models\PaymentIntent;
use App\Models\TransportApplication;
use Illuminate\Support\Facades\DB;

class TransportFeeBatchService
{
    public function raiseDues(int $limit = 100, bool $pushExternal = false): int
    {
        $period = DB::table('academic_periods')->where('is_current', true)->first();
        if ($period === null) return 0;
        $headId = DB::table('fee_heads')->where('code', 'TRANSPORT-BOARDING')->value('id');
        if ($headId === null) {
            $headId = DB::table('fee_heads')->insertGetId(['code' => 'TRANSPORT-BOARDING', 'name' => 'Transport fee', 'service_type' => 'transport', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $applications = TransportApplication::query()->with(['student', 'route', 'stop'])->whereIn('status', ['approved'])->limit($limit)->get();
        $raised = 0;
        foreach ($applications as $application) {
            $amount = (float) (DB::table('transport_route_stops')->where('route_id', $application->route_id)->where('stop_id', $application->stop_id)->value('fare') ?? 0);
            if ($amount <= 0 || DB::table('fee_dues')->where(['student_id' => $application->student_id, 'fee_head_id' => $headId, 'academic_period_id' => $period->id, 'source_type' => 'transport', 'source_id' => $application->id])->exists()) continue;
            $dueId = DB::table('fee_dues')->insertGetId(['student_id' => $application->student_id, 'fee_head_id' => $headId, 'academic_period_id' => $period->id, 'amount_due' => $amount, 'amount_paid' => 0, 'status' => 'due', 'due_on' => today(), 'source_type' => 'transport', 'source_id' => $application->id, 'metadata' => json_encode(['batch' => 'transport:raise-dues', 'external_push_requested' => $pushExternal]), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('transport_fee_sync_logs')->updateOrInsert(['application_id' => $application->id], ['fee_due_id' => $dueId, 'operation' => 'raise_due', 'status' => $pushExternal ? 'external_pending' : 'recorded', 'idempotency_key' => 'transport-due-'.$application->id.'-'.$period->id, 'synced_at' => $pushExternal ? null : now(), 'updated_at' => now(), 'created_at' => now()]);
            $raised++;
        }
        return $raised;
    }

    public function raiseBills(int $limit = 100, bool $pushExternal = false): int
    {
        $payments = PaymentIntent::query()->whereIn('status', ['succeeded', 'paid', 'completed'])->where('purpose_type', 'transport_application')->limit($limit)->get();
        $raised = 0;
        foreach ($payments as $payment) {
            $eventType = 'transport.bill.raised';
            if (DB::table('payment_events')->where('payment_intent_id', $payment->id)->where('event_type', $eventType)->exists()) continue;
            DB::table('payment_events')->insert(['payment_intent_id' => $payment->id, 'gateway_event_id' => 'transport-bill-'.bin2hex(random_bytes(12)), 'event_type' => $eventType, 'status' => $pushExternal ? 'external_pending' : 'recorded', 'amount' => $payment->amount, 'payload' => json_encode(['batch' => 'transport:raise-bills', 'external_push_requested' => $pushExternal]), 'received_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            $raised++;
        }
        return $raised;
    }
}
