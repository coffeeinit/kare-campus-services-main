<?php

declare(strict_types=1);

use App\Models\AcademicPeriod;
use App\Models\PaymentIntent;
use App\Models\StudentProfile;
use App\Services\Hostel\HostelReceiptService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$student = StudentProfile::query()->firstOrFail();
$period = AcademicPeriod::query()->firstOrFail();
$payment = PaymentIntent::query()->create([
    'student_id' => $student->id,
    'academic_period_id' => $period->id,
    'reference' => 'VTEST-'.bin2hex(random_bytes(6)),
    'amount' => 1250.00,
    'currency' => 'INR',
    'purpose_type' => 'hostel',
    'purpose_id' => 1,
    'status' => 'paid',
    'gateway' => 'test',
]);
$service = app(HostelReceiptService::class);
$receipt = $service->issue($payment);
$pdf = $service->renderPdf($receipt);
file_put_contents('/tmp/hostel_receipt_test.pdf', $pdf);
printf("receipt=%s bytes=%d\n", $receipt->receipt_number, strlen($pdf));
