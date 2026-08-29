<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Transport\TransportFeeBatchService;
use Illuminate\Console\Command;

class RaiseTransportDues extends Command
{
    protected $signature = 'transport:raise-dues {--limit=100} {--push-external}';
    protected $description = 'Create idempotent Transport fee dues for approved applications.';

    public function handle(TransportFeeBatchService $batch): int
    {
        $count = $batch->raiseDues((int) $this->option('limit'), (bool) $this->option('push-external'));
        $this->info("Created {$count} Transport fee dues.");
        return self::SUCCESS;
    }
}
