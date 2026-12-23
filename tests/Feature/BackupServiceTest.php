<?php

namespace Tests\Feature;

use App\Services\BackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Sengaja TANPA RefreshDatabase: tes ini memakai database SQLite berupa file sungguhan
 * (VACUUM INTO tidak bisa dijalankan di dalam transaksi) dan tidak boleh mengganggu tes lain.
 */
class BackupServiceTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kos-backup-'.uniqid();
        File::makeDirectory($this->dir);

        $file = $this->dir.DIRECTORY_SEPARATOR.'live.sqlite';
        touch($file);
        config([
            'filesystems.disks.local.root' => $this->dir,
            'database.connections.live' => ['driver' => 'sqlite', 'database' => $file, 'prefix' => '', 'foreign_key_constraints' => true],
            'database.default' => 'live',
        ]);
        Storage::forgetDisk('local');
        DB::purge('live');
        Artisan::call('migrate', ['--database' => 'live', '--force' => true]);
        DB::connection('live')->table('settings')->insert(['key' => 'catatan', 'value' => 'data penting']);
    }

    protected function tearDown(): void
    {
        DB::purge('live');
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_backup_contains_the_data_and_old_files_are_pruned(): void
    {
        config(['kos.backup_keep' => 2]);
        $service = app(BackupService::class);

        $names = [$service->create(), $service->create(), $service->create()];

        $this->assertCount(2, $service->all());
        $this->assertFalse($service->exists($names[0]));
        $this->assertTrue($service->exists($names[2]));
        $this->assertSame($names[2], $service->all()[0]['name']); // terbaru paling atas

        $copy = new \PDO('sqlite:'.Storage::disk('local')->path('backups/'.$names[2]));
        $this->assertSame('data penting', $copy->query("select value from settings where key = 'catatan'")->fetchColumn());
        $this->assertSame(3, (int) DB::connection('live')->table('audit_logs')->where('action', 'backup')->count());
    }
}
