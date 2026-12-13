<?php

namespace App\Console\Commands;

use App\Support\AuditLogger;
use App\Support\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:restore {backup}')]
#[Description('Bir yedeği geri yükler (veritabanı tabloları yedekteki veriyle değiştirilir)')]
class RestoreApp extends Command
{
    public function handle(BackupService $backups): int
    {
        $path = $backups->resolveBackupPath((string) $this->argument('backup'));

        if ($path === null) {
            $this->error('Yedek bulunamadı: '.$this->argument('backup'));

            return self::FAILURE;
        }

        if (! $this->confirm('Mevcut veritabani verileri bu yedekle degistirilecek. Devam edilsin mi?')) {
            $this->info('Vazgecildi.');

            return self::SUCCESS;
        }

        $backups->restore($path);

        AuditLogger::record('backup.restored', null, basename($path));

        $this->info('Geri yukleme tamamlandi: '.$path);

        return self::SUCCESS;
    }
}
