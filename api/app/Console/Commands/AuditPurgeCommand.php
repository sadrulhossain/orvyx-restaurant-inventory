<?php

namespace App\Console\Commands;

use App\Support\AuditPurge;
use Illuminate\Console\Command;

class AuditPurgeCommand extends Command
{
    protected $signature = 'audit:purge';

    protected $description = 'Remove audit entries older than the audit_retention_days setting';

    public function handle(): int
    {
        $this->info('Removed '.AuditPurge::run().' audit entries.');

        return self::SUCCESS;
    }
}
