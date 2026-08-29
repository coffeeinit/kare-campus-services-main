<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = app(App\Services\Transport\TransportFeeBatchService::class);
$first = $service->raiseDues(100);
$second = $service->raiseDues(100);
$firstBills = $service->raiseBills(100);
$secondBills = $service->raiseBills(100);
if ($second !== 0 || $secondBills !== 0) {
    throw new RuntimeException('Transport fee batches are not idempotent.');
}
printf("Transport fee batch verification passed: dues=%d/%d bills=%d/%d\n", $first, $second, $firstBills, $secondBills);
