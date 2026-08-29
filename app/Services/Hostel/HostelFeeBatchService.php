<?php

declare(strict_types=1);

namespace App\Services\Hostel;

use App\Models\HostelAllocation;
use App\Models\PaymentIntent;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HostelFeeBatchService
{
    public function raiseDues(int $limit = 100, bool $pushExternal = false): int
    {
        $period = DB::table('academic_periods')->where('is_current', true)->first();
        if ($period === null) {
            return 0;
        }
        $allocations = HostelAllocation::query()->with(['application.student', 'bed.room.hostel'])->where('status', 'active')->limit($limit)->get();
        $raised = 0;
        foreach ($allocations as $allocation) {
            $student = $allocation->application?->student;
            $hostel = $allocation->bed?->room?->hostel;
            if ($student === null || $hostel === null) {
                continue;
            }
            $amount = (float) DB::table('hostel_charge_types')->where('hostel_id', $hostel->id)->whereIn('category', ['room', 'bed', 'mess'])->where('is_active', true)->sum('amount');
            if ($amount <= 0) {
                continue;
            }
            $headId = DB::table('fee_heads')->where('code', 'HOSTEL-BOARDING')->value('id');
            if ($headId === null) {
                $headId = DB::table('fee_heads')->insertGetId(['code' => 'HOSTEL-BOARDING', 'name' => 'Hostel boarding fee', 'service_type' => 'hostel', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            $existing = DB::table('fee_dues')->where(['student_id' => $student->id, 'fee_head_id' => $headId, 'academic_period_id' => $period->id, 'source_type' => 'hostel', 'source_id' => $allocation->id])->exists();
            if ($existing) {
                continue;
            }
            DB::table('fee_dues')->insert(['student_id' => $student->id, 'fee_head_id' => $headId, 'academic_period_id' => $period->id, 'amount_due' => $amount, 'amount_paid' => 0, 'status' => 'due', 'due_on' => today(), 'source_type' => 'hostel', 'source_id' => $allocation->id, 'metadata' => json_encode(['batch' => 'hostel:raise-dues', 'external_push_requested' => $pushExternal]), 'created_at' => now(), 'updated_at' => now()]);
            $raised++;
        }
        return $raised;
    }

    public function raiseBills(int $limit = 100, bool $pushExternal = false): int
    {
        $payments = PaymentIntent::query()->whereIn('status', ['succeeded', 'paid', 'completed'])->whereIn('purpose_type', ['hostel_fee_due', 'hostel_fee'])->limit($limit)->get();
        $raised = 0;
        foreach ($payments as $payment) {
            $eventExists = DB::table('payment_events')->where('payment_intent_id', $payment->id)->where('event_type', 'hostel.bill.raised')->exists();
            if ($eventExists) {
                continue;
            }
            DB::table('payment_events')->insert(['payment_intent_id' => $payment->id, 'gateway_event_id' => 'hostel-bill-'.bin2hex(random_bytes(12)), 'event_type' => 'hostel.bill.raised', 'status' => $pushExternal ? 'external_pending' : 'recorded', 'amount' => $payment->amount, 'payload' => json_encode(['batch' => 'hostel:raise-bills', 'external_push_requested' => $pushExternal]), 'received_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            $raised++;
        }
        return $raised;
    }
}
