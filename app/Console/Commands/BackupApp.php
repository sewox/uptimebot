<?php

namespace App\Console\Commands;

use App\Support\AuditLogger;
use App\Support\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:backup')]
#[Description('Veritabanı ve depolama dosyalarının yedeğini oluşturur')]
class BackupApp extends Command
{
    public function handle(BackupService $backups): int
    {
        $path = $backups->create();

        AuditLogger::record('backup.created', null, basename($path));

        $this->info('Yedek oluşturuldu: '.$path);

        return self::SUCCESS;
    }
}
