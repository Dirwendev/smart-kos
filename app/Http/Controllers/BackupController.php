<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\BackupService;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    public function index(BackupService $backups)
    {
        return view('backups.index', ['backups' => $backups->all(), 'keep' => config('kos.backup_keep')]);
    }

    public function store(BackupService $backups)
    {
        try {
            $name = $backups->create();
        } catch (\Throwable $e) {
            return back()->with('error', 'Backup gagal: '.$e->getMessage());
        }

        return back()->with('success', "Backup dibuat: {$name}");
    }

    public function download(string $name, BackupService $backups)
    {
        abort_unless($backups->exists($name), 404);
        AuditLog::write('backup', 'Backup', null, "Backup diunduh: {$name}");

        return Storage::disk('local')->download("backups/{$name}");
    }
}
