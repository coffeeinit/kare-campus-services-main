<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Hostel\HostelFeeBatchService;
use Illuminate\Console\Command;

class RaiseHostelBills extends Command
{
    protected $signature = 'hostel:raise-bills {--limit=100} {--push-external : Mark the batch for configured external bill handoff}';
    protected $description = 'Record idempotent Hostel bill-raise events for completed payments.';

    public function handle(HostelFeeBatchService $batch): int
    {
        $count = $batch->raiseBills((int) $this->option('limit'), (bool) $this->option('push-external'));
        $this->info("Recorded {$count} Hostel bill events.");
        return self::SUCCESS;
    }
}
