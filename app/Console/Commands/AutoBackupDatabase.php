<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AutoBackupDatabase extends Command
{
    protected $signature = 'siuisku:backup-auto {--keep=7 : Jumlah maksimal arsip backup otomatis yang dipertahankan}';

    protected $description = 'Membuat backup database SQL otomatis (terkompresi gzip bila tersedia) dengan rotasi retensi aman untuk cPanel';

    public function handle(): int
    {
        $keep = max(1, (int) $this->option('keep'));
        $connectionName = (string) config('database.default');
        $driver = (string) config("database.connections.{$connectionName}.driver", $connectionName);
        $databaseName = basename((string) config("database.connections.{$connectionName}.database", 'database'));

        $dir = storage_path('app/private/backups/auto');
        File::ensureDirectoryExists($dir);

        $sql = $this->buildSqlDump($driver, $databaseName);
        $safeDb = preg_replace('/[^a-zA-Z0-9_-]/', '_', $databaseName);
        $stamp = now('Asia/Jakarta')->format('Ymd-His');

        if (function_exists('gzencode')) {
            $filename = "auto-backup-{$safeDb}-{$stamp}.sql.gz";
            $payload = gzencode($sql, 6);
            File::put($dir.DIRECTORY_SEPARATOR.$filename, $payload !== false ? $payload : $sql);
        } else {
            $filename = "auto-backup-{$safeDb}-{$stamp}.sql";
            File::put($dir.DIRECTORY_SEPARATOR.$filename, $sql);
        }

        // Rotasi retensi: hapus file backup lama yang melebihi batas --keep
        $files = collect(File::files($dir))
            ->filter(fn ($f) => str_starts_with($f->getFilename(), 'auto-backup-'))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        $deleted = 0;
        foreach ($files->slice($keep) as $oldFile) {
            if (File::delete($oldFile->getPathname())) {
                $deleted++;
            }
        }

        $this->info("Backup otomatis tersimpan: {$filename} (retensi={$keep}, dihapus={$deleted}).");

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function getTableNames(string $driver): array
    {
        if ($driver === 'mysql' || $driver === 'mariadb') {
            $rows = DB::select('SHOW TABLES');

            return array_values(array_map(fn (object $row) => (string) array_values((array) $row)[0], $rows));
        }

        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

            return array_values(array_map(fn (object $row) => (string) $row->name, $rows));
        }

        return [];
    }

    private function buildSqlDump(string $driver, string $databaseName): string
    {
        $pdo = DB::connection()->getPdo();
        $tables = $this->getTableNames($driver);

        $lines = [
            '-- SIUISKU Auto Database Backup',
            '-- Database: '.$databaseName,
            '-- Generated at: '.now('Asia/Jakarta')->toDateTimeString().' WIB',
            '',
        ];

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $lines[] = '';
        } elseif ($driver === 'sqlite') {
            $lines[] = 'PRAGMA foreign_keys=OFF;';
            $lines[] = '';
        }

        foreach ($tables as $table) {
            $quotedTable = $driver === 'sqlite'
                ? '"'.str_replace('"', '""', $table).'"'
                : '`'.str_replace('`', '``', $table).'`';
            $lines[] = "DROP TABLE IF EXISTS {$quotedTable};";

            if ($driver === 'mysql' || $driver === 'mariadb') {
                $create = DB::selectOne("SHOW CREATE TABLE {$quotedTable}");
                $createValues = array_values((array) $create);
                $lines[] = ($createValues[1] ?? '').';';
            } elseif ($driver === 'sqlite') {
                $create = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]);
                if ($create && filled($create->sql)) {
                    $lines[] = $create->sql.';';
                }
            }

            foreach (DB::table($table)->cursor() as $row) {
                $rowArray = (array) $row;
                $columns = array_map(
                    fn (string $col) => $driver === 'sqlite' ? '"'.str_replace('"', '""', $col).'"' : '`'.str_replace('`', '``', $col).'`',
                    array_keys($rowArray)
                );
                $values = array_map(function (mixed $value) use ($pdo): string {
                    if ($value === null) {
                        return 'NULL';
                    }

                    return $pdo->quote((string) $value);
                }, array_values($rowArray));

                $lines[] = 'INSERT INTO '.$quotedTable.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).');';
            }

            $lines[] = '';
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        } elseif ($driver === 'sqlite') {
            $lines[] = 'PRAGMA foreign_keys=ON;';
        }

        return implode("\n", $lines)."\n";
    }
}
