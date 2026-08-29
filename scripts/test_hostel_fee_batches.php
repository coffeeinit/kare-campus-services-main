<?php

declare(strict_types=1);

use App\Models\AcademicPeriod;
use App\Models\HostelAllocation;
use App\Models\HostelApplication;
use App\Models\HostelBed;
use App\Models\StudentProfile;
use App\Services\Hostel\HostelFeeBatchService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$student = StudentProfile::query()->firstOrFail();
$cycle = DB::table('booking_cycles')->where('service_type', 'hostel')->first();
$bed = HostelBed::query()->where('status', 'available')->firstOrFail();
$application = HostelApplication::query()->firstOrCreate(['student_id' => $student->id, 'booking_cycle_id' => $cycle->id], ['reference' => 'BATCH-'.bin2hex(random_bytes(5)), 'status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
$allocation = HostelAllocation::query()->firstOrCreate(['application_id' => $application->id, 'bed_id' => $bed->id], ['starts_at' => now()->subDay(), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
$countA = app(HostelFeeBatchService::class)->raiseDues();
$countB = app(HostelFeeBatchService::class)->raiseDues();
$dueCount = DB::table('fee_dues')->where('source_type', 'hostel')->where('source_id', $allocation->id)->count();
if ($countA !== 1 || $countB !== 0 || $dueCount !== 1) {
    throw new RuntimeException("Due batch was not idempotent: first={$countA}, second={$countB}, rows={$dueCount}");
}
printf("allocation=%d first_dues=%d second_dues=%d persisted_dues=%d\n", $allocation->id, $countA, $countB, $dueCount);
