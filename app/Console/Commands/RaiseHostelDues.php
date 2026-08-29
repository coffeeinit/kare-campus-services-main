<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Hostel\HostelFeeBatchService;
use Illuminate\Console\Command;

class RaiseHostelDues extends Command
{
    protected $signature = 'hostel:raise-dues {--limit=100} {--push-external : Request the configured fee API push instead of local-only recording}';
    protected $description = 'Create idempotent Hostel fee dues for active allocations.';

    public function handle(HostelFeeBatchService $batch): int
    {
        $count = $batch->raiseDues((int) $this->option('limit'), (bool) $this->option('push-external'));
        $this->info("Created {$count} Hostel fee dues.");
        return self::SUCCESS;
    }
}
