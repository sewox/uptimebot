<?php

namespace App\Console\Commands;

use App\Support\AppUpdater;
use Illuminate\Console\Command;

class CheckAppUpdates extends Command
{
    protected $signature = 'app:check-updates';

    protected $description = 'Yeni sürüm yayınlanmışsa uygulamayı kendine günceller';

    public function handle(): int
    {
        $updater = app(AppUpdater::class);
        $latest = $updater->latestVersion();

        if ($latest === null) {
            $this->warn('Güncelleme kontrolü yapılamadı.');

            return self::SUCCESS;
        }

        $updater->rememberLatestVersion($latest);
        $updater->rememberCheckTime();

        $current = $updater->currentVersion();

        if (version_compare($latest, $current, '<=')) {
            $this->info("Uygulama güncel: v{$latest}");

            return self::SUCCESS;
        }

        $this->info("Yeni sürüm yakalandı: v{$current} → v{$latest}");

        try {
            $updater->update($latest);
        } catch (\Throwable) {
            $updater->rollback($current);

            $this->error("Güncelleme başarısız oldu; v{$current} sürümüne geri dönüldü.");

            return self::FAILURE;
        }

        $this->info("Uygulama güncellendi: v{$latest}");

        return self::SUCCESS;
    }
}
