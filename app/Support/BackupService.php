<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Phar;
use PharData;
use RuntimeException;

class BackupService
{
    public function __construct(
        private readonly ?string $backupsPath = null,
        private readonly ?string $connection = null,
    ) {}

    public function backupsPath(): string
    {
        return $this->backupsPath ?? storage_path('app/backups');
    }

    /**
     * @return array<int, array{name: string, path: string, size: int, created_at: string}>
     */
    public function list(): array
    {
        $directory = $this->backupsPath();

        if (! is_dir($directory)) {
            return [];
        }

        return collect(glob($directory.'/*.tar.gz') ?: [])
            ->map(fn (string $path): array => [
                'name' => basename($path),
                'path' => $path,
                'size' => (int) filesize($path),
                'created_at' => date('Y-m-d H:i:s', (int) filemtime($path)),
            ])
            ->sortByDesc('created_at')
            ->values()
            ->all();
    }

    public function create(): string
    {
        $directory = $this->backupsPath();
        File::ensureDirectoryExists($directory);

        $timestamp = now()->format('Ymd-His');
        $filename = 'backup-'.$timestamp.'-'.substr(bin2hex(random_bytes(2)), 0, 4).'.tar.gz';
        $archivePath = $directory.'/'.$filename;
        $staging = $directory.'/.staging-'.$timestamp.'-'.bin2hex(random_bytes(2));

        try {
            File::ensureDirectoryExists($staging.'/files');
            file_put_contents($staging.'/database.sql', $this->dumpSql());

            file_put_contents($staging.'/manifest.json', json_encode([
                'created_at' => now()->toIso8601String(),
                'app_version' => (string) config('app.version'),
                'driver' => DB::connection($this->connection())->getDriverName(),
            ], JSON_PRETTY_PRINT));

            $this->copyStorageFiles($staging.'/files');

            $phar = new PharData($directory.'/.tmp-'.$filename.'.tar');
            $phar->buildFromDirectory($staging);
            $phar->compress(Phar::GZ);
            unset($phar);

            @unlink($directory.'/.tmp-'.$filename.'.tar');
            rename($directory.'/.tmp-'.$filename.'.tar.gz', $archivePath);
        } finally {
            File::deleteDirectory($staging);
        }

        return $archivePath;
    }

    public function restore(string $archivePath): void
    {
        if (! is_file($archivePath)) {
            throw new RuntimeException('Backup file not found.');
        }

        $phar = new PharData($archivePath);
        $manifest = null;
        $sql = null;

        foreach (new \RecursiveIteratorIterator($phar) as $file) {
            $relative = str_replace('\\', '/', $file->getPathname());
            $name = basename($relative);

            if ($name === 'manifest.json') {
                $manifest = json_decode($file->getContent(), true);
            }

            if ($name === 'database.sql') {
                $sql = $file->getContent();
            }
        }

        unset($phar);

        if (! is_array($manifest) || ! is_string($sql) || $sql === '') {
            throw new RuntimeException('Invalid backup archive (missing manifest or database dump).');
        }

        $connection = DB::connection($this->connection());

        $connection->beginTransaction();

        try {
            $connection->getPdo()->exec($sql);
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }
    }

    public function delete(string $filename): bool
    {
        $path = $this->resolveBackupPath($filename);

        return $path !== null && @unlink($path);
    }

    public function resolveBackupPath(string $filename): ?string
    {
        $base = basename($filename);
        $path = $this->backupsPath().'/'.$base;

        return is_file($path) ? $path : null;
    }

    public function pruneOlderThan(int $days): int
    {
        $cutoff = now()->subDays($days)->timestamp;
        $deleted = 0;

        foreach ($this->list() as $backup) {
            if ((int) filemtime($backup['path']) < $cutoff && @unlink($backup['path'])) {
                $deleted++;
            }
        }

        return $deleted;
    }

    private function connection(): string
    {
        return $this->connection ?? (string) config('database.default');
    }

    private function copyStorageFiles(string $destination): void
    {
        $source = storage_path('app');
        $backups = realpath($this->backupsPath()) ?: $this->backupsPath();

        File::ensureDirectoryExists($destination);

        foreach (File::allFiles($source) as $file) {
            $path = $file->getPathname();

            if (str_starts_with($path, $backups)) {
                continue;
            }

            $relative = substr($path, strlen($source) + 1);
            File::ensureDirectoryExists(dirname($destination.'/'.$relative));
            File::copy($path, $destination.'/'.$relative);
        }
    }

    private function dumpSql(): string
    {
        $connection = DB::connection($this->connection());
        $pdo = $connection->getPdo();
        $driver = $connection->getDriverName();
        $tables = $this->tables($connection, $driver);

        $lines = [
            '-- UptimeBot backup generated '.now()->toIso8601String(),
        ];

        if ($driver === 'sqlite') {
            $lines[] = 'PRAGMA foreign_keys = OFF;';

            foreach ($tables as $table) {
                $lines[] = 'DELETE FROM "'.$table.'";';
            }
        } elseif ($tables !== []) {
            $quoted = collect($tables)->map(fn (string $table): string => '"'.$table.'"')->implode(', ');
            $lines[] = 'TRUNCATE TABLE '.$quoted.' CASCADE;';
        }

        foreach ($tables as $table) {
            $columns = $this->columns($connection, $driver, $table);

            if ($columns === []) {
                continue;
            }

            $columnList = collect($columns)->map(fn (string $column): string => '"'.$column.'"')->implode(', ');
            $rows = $connection->table($table)->get();

            foreach ($rows as $row) {
                $values = collect($columns)
                    ->map(fn (string $column): string => $this->quoteValue($pdo, $driver, $row->{$column} ?? null))
                    ->implode(', ');

                $lines[] = 'INSERT INTO "'.$table.'" ('.$columnList.') VALUES ('.$values.');';
            }

            if ($driver === 'pgsql' && in_array('id', $columns, true)) {
                $sequence = $connection->selectOne(
                    "SELECT pg_get_serial_sequence(?, 'id') AS seq",
                    [$table],
                )?->seq ?? null;

                if ($sequence) {
                    $lines[] = "SELECT setval('{$sequence}', COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), false);";
                }
            }
        }

        if ($driver === 'sqlite') {
            $lines[] = 'PRAGMA foreign_keys = ON;';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @return array<int, string>
     */
    private function tables($connection, string $driver): array
    {
        if ($driver === 'sqlite') {
            return collect($connection->select(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name",
            ))->pluck('name')->map(fn ($name): string => (string) $name)->all();
        }

        return collect($connection->select(
            "SELECT tablename AS name FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename",
        ))->pluck('name')->map(fn ($name): string => (string) $name)->all();
    }

    /**
     * @return array<int, string>
     */
    private function columns($connection, string $driver, string $table): array
    {
        if ($driver === 'sqlite') {
            return collect($connection->select('PRAGMA table_info("'.$table.'")'))
                ->pluck('name')
                ->map(fn ($name): string => (string) $name)
                ->all();
        }

        return collect($connection->select(
            'SELECT column_name AS name FROM information_schema.columns WHERE table_schema = ? AND table_name = ? ORDER BY ordinal_position',
            ['public', $table],
        ))->pluck('name')->map(fn ($name): string => (string) $name)->all();
    }

    private function quoteValue(\PDO $pdo, string $driver, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $driver === 'pgsql' ? ($value ? 'true' : 'false') : ($value ? '1' : '0');
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return rtrim(rtrim(sprintf('%.14F', $value), '0'), '.') ?: '0';
        }

        return $pdo->quote((string) $value);
    }
}
