<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Check;
use App\Models\MonitorDailyStat;
use App\Models\NotificationLog;
use App\Support\BackupService;
use Illuminate\Console\Command;

class PruneChecks extends Command
{
    protected $signature = 'checks:prune {--days= : Saklama süresi (gün)}';

    protected $description = 'Eski kontrol kayıtlarını ve bildirim günlüklerini temizler';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('uptime.check_retention_days', 90));
        $cutoff = now()->subDays($days);

        $checks = Check::query()->where('checked_at', '<', $cutoff)->delete();
        $logs = NotificationLog::query()->where('created_at', '<', $cutoff)->delete();
        $stats = MonitorDailyStat::query()->where('date', '<', now()->subDays(400)->startOfDay())->delete();
        $audits = AuditLog::query()->where('created_at', '<', now()->subDays(365))->delete();
        $backups = app(BackupService::class)->pruneOlderThan((int) config('uptime.backup_retention_days', 30));

        $this->info("{$checks} kontrol, {$logs} bildirim günlüğü, {$stats} günlük istatistik, {$audits} denetim kaydı ve {$backups} yedek silindi.");

        return self::SUCCESS;
    }
}
