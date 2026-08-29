<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Transport\TransportFeeBatchService;
use Illuminate\Console\Command;

class RaiseTransportBills extends Command
{
    protected $signature = 'transport:raise-bills {--limit=100} {--push-external}';
    protected $description = 'Record idempotent Transport bill events for successful payments.';

    public function handle(TransportFeeBatchService $batch): int
    {
        $count = $batch->raiseBills((int) $this->option('limit'), (bool) $this->option('push-external'));
        $this->info("Recorded {$count} Transport bill events.");
        return self::SUCCESS;
    }
}
