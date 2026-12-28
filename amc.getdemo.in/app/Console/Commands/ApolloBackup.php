<?php

namespace App\Console\Commands;

use App\Services\Ops\BackupService;
use Illuminate\Console\Command;

class ApolloBackup extends Command
{
    protected $signature = 'apollo:backup {--list : Show existing backups}';

    protected $description = 'Back up the database and uploaded files to storage/app/private/backups (or BACKUP_DISK)';

    public function handle(BackupService $backups): int
    {
        if ($this->option('list')) {
            $this->table(['Backup', 'Size (MB)', 'Created'], array_map(fn ($b) => [$b['name'], round($b['size'] / 1048576, 2), $b['created_at']], $backups->list()));

            return self::SUCCESS;
        }
        $this->line('Backing up…');
        try {
            $r = $backups->run();
        } catch (\Throwable $e) {
            $this->error('Backup failed: '.$e->getMessage());
            report($e);

            return self::FAILURE;
        }
        $this->info(sprintf('Saved %s (%.2f MB, database via %s, %d files). Removed %d old backup(s).', $r['name'], $r['size'] / 1048576, $r['db_method'], $r['files'], $r['pruned']));

        return self::SUCCESS;
    }
}
