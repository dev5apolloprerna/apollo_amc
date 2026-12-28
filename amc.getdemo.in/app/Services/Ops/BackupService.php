<?php

namespace App\Services\Ops;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Full backup = database dump (mysqldump, or a built-in PHP dump when
 * mysqldump is not available) + private uploads (logos, photos, signatures),
 * zipped to the backup disk, with old backups pruned.
 */
class BackupService
{
    public const DIR = 'backups';

    /** @return array{name:string, size:int, db_method:string, files:int, pruned:int} */
    public function run(): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('PHP zip extension is not enabled (WAMP: PHP → PHP extensions → zip).');
        }
        $stamp = now()->format('Ymd-His');
        $work = storage_path('app/backup-tmp-'.$stamp);
        @mkdir($work, 0700, true);
        try {
            $sqlFile = $work.'/database.sql';
            $method = $this->dumpDatabase($sqlFile);

            $zipPath = $work.'/apollo-backup-'.$stamp.'.zip';
            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
                throw new \RuntimeException('Could not create the backup zip.');
            }
            $zip->addFile($sqlFile, 'database.sql');
            $files = 0;
            if (config('apollo.backup.include_files')) {
                $root = Storage::disk('local')->path('');
                foreach (Storage::disk('local')->allFiles() as $rel) {
                    if (str_starts_with($rel, self::DIR.'/') || str_starts_with($rel, 'backup-tmp-')) {
                        continue;
                    }
                    $zip->addFile($root.$rel, 'files/'.$rel);
                    $files++;
                }
            }
            $zip->addFromString('README.txt', "Apollo AMC backup {$stamp}\r\nDB: {$method}\r\nRestore: see docs/deployment/backup-restore.md\r\n");
            $zip->close();

            $name = basename($zipPath);
            $disk = Storage::disk((string) config('apollo.backup.disk', 'local'));
            $stream = fopen($zipPath, 'rb');
            $disk->put(self::DIR.'/'.$name, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            return ['name' => $name, 'size' => (int) filesize($zipPath), 'db_method' => $method, 'files' => $files, 'pruned' => $this->prune()];
        } finally {
            $this->rmdir($work);
        }
    }

    /** @return list<array{name:string, size:int, created_at:string}> newest first */
    public function list(): array
    {
        $disk = Storage::disk((string) config('apollo.backup.disk', 'local'));

        return collect($disk->files(self::DIR))->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->map(fn ($f) => ['name' => basename($f), 'size' => $disk->size($f), 'created_at' => date('c', $disk->lastModified($f))])
            ->sortByDesc('created_at')->values()->all();
    }

    public function path(string $name): ?string
    {
        if (! preg_match('/^apollo-backup-\d{8}-\d{6}\.zip$/', $name)) {
            return null;
        }
        $disk = Storage::disk((string) config('apollo.backup.disk', 'local'));

        return $disk->exists(self::DIR.'/'.$name) ? self::DIR.'/'.$name : null;
    }

    public function prune(): int
    {
        $keep = max(1, (int) config('apollo.backup.keep_days', 14));
        $disk = Storage::disk((string) config('apollo.backup.disk', 'local'));
        $n = 0;
        $all = collect($disk->files(self::DIR))->filter(fn ($f) => str_ends_with($f, '.zip'))->sortByDesc(fn ($f) => $disk->lastModified($f))->values();
        foreach ($all->slice(3) as $f) { // always keep the newest three
            if ($disk->lastModified($f) < now()->subDays($keep)->getTimestamp()) {
                $disk->delete($f);
                $n++;
            }
        }

        return $n;
    }

    private function dumpDatabase(string $file): string
    {
        $conn = DB::connection();
        $driver = $conn->getDriverName();
        if ($driver === 'sqlite') {
            $db = (string) $conn->getConfig('database');
            if ($db === ':memory:' || ! is_file($db)) {
                $this->phpDump($file);

                return 'php';
            }
            copy($db, $file.'.sqlite');
            file_put_contents($file, "-- SQLite database copied as database.sql.sqlite\n");

            return 'sqlite-copy';
        }
        if ($driver === 'mysql' || $driver === 'mariadb') {
            if (($bin = $this->mysqldump()) && $this->runMysqldump($bin, $file)) {
                return 'mysqldump';
            }
            $this->phpDump($file);

            return 'php';
        }
        throw new \RuntimeException("Backups support MySQL/MariaDB/SQLite, not {$driver}.");
    }

    private function mysqldump(): ?string
    {
        $configured = config('apollo.backup.mysqldump');
        if ($configured && is_file($configured)) {
            return $configured;
        }
        if ($found = (new ExecutableFinder)->find('mysqldump')) {
            return $found;
        }
        foreach (glob('C:/wamp64/bin/mysql/*/bin/mysqldump.exe') ?: [] as $wamp) {
            return $wamp;
        }

        return null;
    }

    private function runMysqldump(string $bin, string $file): bool
    {
        $c = DB::connection()->getConfig();
        $cmd = [$bin, '--host='.($c['host'] ?? '127.0.0.1'), '--port='.($c['port'] ?? 3306), '--user='.($c['username'] ?? 'root'),
            '--single-transaction', '--quick', '--routines', '--no-tablespaces', '--default-character-set=utf8mb4', '--result-file='.$file, (string) $c['database']];
        $p = new Process($cmd, null, ['MYSQL_PWD' => (string) ($c['password'] ?? '')], null, 1800);
        $p->run();

        return $p->isSuccessful() && is_file($file) && filesize($file) > 0;
    }

    /** Portable dump through PDO (slower; used when mysqldump is not found). */
    private function phpDump(string $file): void
    {
        $conn = DB::connection();
        $pdo = $conn->getPdo();
        $mysql = in_array($conn->getDriverName(), ['mysql', 'mariadb'], true);
        $fh = fopen($file, 'wb');
        fwrite($fh, "-- Apollo AMC database dump ".now()->toIso8601String()."\n");
        if ($mysql) {
            fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = array_map(fn ($r) => array_values((array) $r)[0], $conn->select('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\''));
        } else {
            $tables = array_map(fn ($r) => $r->name, $conn->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"));
        }
        $q = fn ($n) => $mysql ? '`'.str_replace('`', '``', $n).'`' : '"'.str_replace('"', '""', $n).'"';
        foreach ($tables as $t) {
            if ($mysql) {
                $create = (array) $conn->selectOne('SHOW CREATE TABLE '.$q($t));
                fwrite($fh, 'DROP TABLE IF EXISTS '.$q($t).";\n".array_values($create)[1].";\n\n");
            } else {
                fwrite($fh, $conn->selectOne("SELECT sql FROM sqlite_master WHERE name = ?", [$t])->sql.";\n\n");
            }
            $batch = [];
            foreach (DB::table($t)->cursor() as $row) {
                $vals = array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)), (array) $row);
                $batch[] = '('.implode(',', $vals).')';
                if (count($batch) >= 200) {
                    fwrite($fh, 'INSERT INTO '.$q($t).' VALUES '.implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($fh, 'INSERT INTO '.$q($t).' VALUES '.implode(",\n", $batch).";\n");
            }
            fwrite($fh, "\n");
        }
        if ($mysql) {
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
        fclose($fh);
    }

    private function rmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $f) {
            if ($f !== '.' && $f !== '..') {
                is_dir("$dir/$f") ? $this->rmdir("$dir/$f") : @unlink("$dir/$f");
            }
        }
        @rmdir($dir);
    }
}
