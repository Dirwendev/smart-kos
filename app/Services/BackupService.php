<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Backup database ke storage/app/private/backups.
 * SQLite: salinan konsisten lewat VACUUM INTO. MySQL/MariaDB: mysqldump.
 */
class BackupService
{
    public const NAME_PATTERN = '/^smartkos-\d{8}-\d{6}(-\d+)?\.(sqlite|sql)$/';

    public function create(): string
    {
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");

        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');

        $extension = $driver === 'sqlite' ? 'sqlite' : 'sql';
        $base = 'smartkos-'.now()->format('Ymd-His');
        $name = "{$base}.{$extension}";
        for ($i = 2; $disk->exists("backups/{$name}"); $i++) {
            $name = "{$base}-{$i}.{$extension}";
        }
        $path = $disk->path("backups/{$name}");

        match ($driver) {
            'sqlite' => $this->backupSqlite($connection, $path),
            'mysql', 'mariadb' => $this->backupMysql($connection, $path),
            default => throw new RuntimeException("Backup belum mendukung database {$driver}."),
        };

        AuditLog::write('backup', 'Backup', null, "Backup dibuat: {$name}");
        $this->prune();

        return $name;
    }

    /** @return array<int, array{name: string, size: int, modified: \Carbon\Carbon}> terbaru lebih dulu */
    public function all(): array
    {
        $disk = Storage::disk('local');
        $files = [];
        foreach ($disk->files('backups') as $file) {
            $name = basename($file);
            if (preg_match(self::NAME_PATTERN, $name)) {
                $files[] = ['name' => $name, 'size' => $disk->size($file), 'modified' => \Carbon\Carbon::createFromTimestamp($disk->lastModified($file))];
            }
        }
        // Terbaru dulu. Nama dengan akhiran -2, -3 (dibuat di detik yang sama) dihitung lebih baru.
        $key = fn (string $name) => preg_replace('/^(smartkos-\d{8}-\d{6})(?:-(\d+))?\.\w+$/', '$1', $name)
            .'-'.str_pad(preg_replace('/^smartkos-\d{8}-\d{6}(?:-(\d+))?\.\w+$/', '$1', $name) ?: '1', 4, '0', STR_PAD_LEFT);
        usort($files, fn ($a, $b) => strcmp($key($b['name']), $key($a['name'])));

        return $files;
    }

    public function exists(string $name): bool
    {
        return preg_match(self::NAME_PATTERN, $name) === 1 && Storage::disk('local')->exists("backups/{$name}");
    }

    public function prune(): void
    {
        $keep = max(1, (int) config('kos.backup_keep', 14));
        foreach (array_slice($this->all(), $keep) as $old) {
            Storage::disk('local')->delete("backups/{$old['name']}");
        }
    }

    protected function backupSqlite(string $connection, string $path): void
    {
        $source = config("database.connections.{$connection}.database");
        if ($source === ':memory:' || ! is_file($source)) {
            throw new RuntimeException('Database SQLite tidak ditemukan sebagai file.');
        }

        try {
            DB::connection($connection)->statement('VACUUM INTO ?', [$path]);
        } catch (\Throwable) {
            // VACUUM tidak bisa dijalankan di dalam transaksi: pakai salinan file biasa
            File::copy($source, $path);
        }
    }

    protected function backupMysql(string $connection, string $path): void
    {
        $c = config("database.connections.{$connection}");
        $process = new Process([
            config('kos.mysqldump_path', 'mysqldump'), '--single-transaction', '--routines',
            '-h', (string) $c['host'], '-P', (string) $c['port'], '-u', (string) $c['username'],
            '--result-file='.$path, (string) $c['database'],
        ], null, ['MYSQL_PWD' => (string) ($c['password'] ?? '')]);
        $process->setTimeout(300)->run();

        if (! $process->isSuccessful()) {
            File::delete($path);
            throw new RuntimeException('mysqldump gagal: '.trim($process->getErrorOutput()));
        }
    }
}
