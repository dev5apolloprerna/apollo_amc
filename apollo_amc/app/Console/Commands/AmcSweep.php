<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Amc\AmcContractService;
use Illuminate\Console\Command;

/**
 * Daily: move AMC contracts between active / expiring_soon / expired and refresh
 * warranty statuses, per company timezone. Direct SQL (no tenant scope needed).
 */
class AmcSweep extends Command
{
    protected $signature = 'apollo:amc:sweep';

    protected $description = 'Update AMC contract and warranty statuses by date';

    public function handle(): int
    {
        $changed = 0;
        Company::where('status', 'active')->select(['id', 'timezone'])->chunkById(200, function ($companies) use (&$changed) {
            foreach ($companies as $co) {
                $changed += AmcContractService::refreshStatuses($co->id, $co->timezone);
            }
        });
        $this->info("AMC statuses changed: {$changed}");

        return self::SUCCESS;
    }
}
