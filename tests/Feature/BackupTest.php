<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kos-backup-'.uniqid();
        File::makeDirectory($this->dir);
        config(['filesystems.disks.local.root' => $this->dir]);
        Storage::forgetDisk('local');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_download_only_accepts_real_backup_names_and_only_for_the_owner(): void
    {
        $this->seed();
        User::query()->update(['must_change_password' => false]);
        Storage::disk('local')->put('backups/smartkos-20261215-020000.sqlite', 'x');
        Storage::disk('local')->put('rahasia.txt', 'jangan bocor');
        $owner = User::where('role', 'owner')->first();

        $this->actingAs($owner)->get('/backups')->assertOk()->assertSee('smartkos-20261215-020000.sqlite');
        $this->get('/backups/smartkos-20261215-020000.sqlite')->assertOk();
        $this->get('/backups/rahasia.txt')->assertNotFound();
        $this->get('/backups/..%2F..%2F.env')->assertNotFound();

        $this->actingAs(User::where('role', 'admin')->first())->get('/backups')->assertForbidden();
    }
}
