<?php

declare(strict_types=1);

use App\Models\AcademicPeriod;
use App\Models\PaymentIntent;
use App\Models\StudentProfile;
use App\Services\Payments\PaymentCallbackService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['services.payment_gateways.test.webhook_secret' => 'local-test-secret']);
$student = StudentProfile::query()->firstOrFail();
$period = AcademicPeriod::query()->firstOrFail();
$headId = DB::table('fee_heads')->insertGetId(['code' => 'HOSTEL-TEST-'.bin2hex(random_bytes(3)), 'name' => 'Hostel smoke-test fee', 'service_type' => 'hostel', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
$dueId = DB::table('fee_dues')->insertGetId(['student_id' => $student->id, 'fee_head_id' => $headId, 'academic_period_id' => $period->id, 'amount_due' => 750, 'amount_paid' => 0, 'status' => 'due', 'source_type' => 'hostel', 'source_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
$reference = 'RECON-'.bin2hex(random_bytes(5));
$payment = PaymentIntent::query()->create(['student_id' => $student->id, 'academic_period_id' => $period->id, 'reference' => $reference, 'amount' => 750, 'currency' => 'INR', 'purpose_type' => 'hostel_fee_due', 'purpose_id' => $dueId, 'status' => 'created', 'gateway' => 'test']);
$payload = ['event_id' => 'event-'.bin2hex(random_bytes(5)), 'reference' => $reference, 'status' => 'success', 'event_type' => 'payment.updated', 'amount' => 750];
$raw = json_encode($payload, JSON_THROW_ON_ERROR);
$request = Request::create('/payments/callback/test', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYMENT_SIGNATURE' => hash_hmac('sha256', $raw, 'local-test-secret')], $raw);
$service = app(PaymentCallbackService::class);
$service->process($request, 'test');
$service->process($request, 'test');
$due = DB::table('fee_dues')->find($dueId);
if ($due->status !== 'paid' || (float) $due->amount_paid !== 750.0 || DB::table('payment_events')->where('payment_intent_id', $payment->id)->count() !== 1) {
    throw new RuntimeException('Hostel payment reconciliation smoke test failed.');
}
printf("reconciled_due=%d status=%s amount_paid=%s events=%d\n", $dueId, $due->status, $due->amount_paid, DB::table('payment_events')->where('payment_intent_id', $payment->id)->count());
