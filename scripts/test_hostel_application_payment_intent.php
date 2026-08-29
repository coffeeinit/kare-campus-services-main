<?php

declare(strict_types=1);

use App\Models\HostelApplication;
use App\Models\HostelApplicationPreference;
use App\Services\Hostel\HostelApplicationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$application = HostelApplication::query()->firstOrFail();
$application->update(['status' => 'submitted']);
HostelApplicationPreference::updateOrCreate(['application_id' => $application->id], ['payable_amount' => 1250, 'semester_year' => '2026-27', 'bed_type' => 'shared', 'room_type' => 'double', 'food_diet' => 'veg', 'mess_type' => 'standard']);
$service = app(HostelApplicationService::class);
$first = $service->createPaymentIntent($application);
$second = $service->createPaymentIntent($application);
if ($first->id !== $second->id || DB::table('payment_intents')->where('purpose_type', 'hostel_application')->where('purpose_id', $application->id)->count() !== 1) {
    throw new RuntimeException('Hostel application payment intent is not idempotent.');
}
printf("application=%d payment_intent=%d reference=%s amount=%s\n", $application->id, $first->id, $first->reference, $first->amount);
