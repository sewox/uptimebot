<?php

namespace App\Http\Controllers;

use App\Support\AuditLogger;
use App\Support\BackupService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsBackupController extends Controller
{
    public function store(BackupService $backups): RedirectResponse
    {
        $path = $backups->create();

        AuditLogger::record('backup.created', null, basename($path));

        return back()->with('success', __('Yedek oluşturuldu.'));
    }

    public function download(BackupService $backups, string $backup): BinaryFileResponse
    {
        $path = $backups->resolveBackupPath($backup);

        abort_if($path === null, 404);

        return response()->download($path);
    }

    public function destroy(BackupService $backups, string $backup): RedirectResponse
    {
        abort_unless($backups->delete($backup), 404);

        AuditLogger::record('backup.deleted', null, basename($backup));

        return back()->with('success', __('Yedek silindi.'));
    }
}
