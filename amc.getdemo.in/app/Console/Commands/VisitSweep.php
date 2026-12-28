<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Service\VisitService;
use Illuminate\Console\Command;

/** Daily: mark visits that were not done on their planned date as overdue (per company timezone). */
class VisitSweep extends Command
{
    protected $signature = 'apollo:visits:sweep';

    protected $description = 'Mark missed service visits as overdue';

    public function handle(): int
    {
        $changed = 0;
        Company::where('status', 'active')->select(['id', 'timezone'])->chunkById(200, function ($companies) use (&$changed) {
            foreach ($companies as $co) {
                $changed += VisitService::markOverdue($co->id, $co->timezone);
            }
        });
        $this->info("Visits marked overdue: {$changed}");

        return self::SUCCESS;
    }
}
