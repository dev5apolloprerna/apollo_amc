<?php

namespace App\Console\Commands;

use App\Support\Setup\HealthChecks;
use Illuminate\Console\Command;

class ApolloDoctor extends Command
{
    protected $signature = 'apollo:doctor {--production : Also run go-live checks (https, debug off, mail, scheduler, backups…)}';

    protected $description = 'Check PHP, .env, JWT, cache, queue and database setup and explain how to fix problems';

    public function handle(HealthChecks $checks): int
    {
        $this->newLine();
        $this->line('<options=bold>Apollo AMC — environment check</>');
        $this->newLine();

        $failed = 0;
        foreach (array_merge($checks->all(), $this->option('production') ? $checks->production() : []) as [$status, $label, $detail]) {
            $icon = ['ok' => '<fg=green>✔</>', 'warn' => '<fg=yellow>!</>', 'fail' => '<fg=red>✘</>'][$status];
            $this->line(sprintf(' %s  %-22s %s', $icon, $label, $detail));
            $failed += $status === 'fail' ? 1 : 0;
        }

        $this->newLine();
        if ($failed) {
            $this->error(" {$failed} problem(s) found. Most can be fixed automatically with: php artisan apollo:install");

            return self::FAILURE;
        }
        $this->info(' Everything looks good.');
        $this->line(' API:  '.rtrim((string) config('app.url'), '/').'/api/v1/health');
        $this->line(' Web:  '.config('apollo.frontend_url').'/login   (Super Admin: '.config('apollo.frontend_url').'/admin/login)');

        return self::SUCCESS;
    }
}
