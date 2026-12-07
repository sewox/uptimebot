<?php

namespace App\Console\Commands;

use App\Support\AppUpdater;
use Illuminate\Console\Command;

class UpdateApp extends Command
{
    protected $signature = 'app:update {version?}';

    protected $description = 'Uygulamayı belirtilen sürümde günceller';

    public function handle(): int
    {
        $version = (string) ($this->argument('version') ?? app(AppUpdater::class)->latestVersion() ?? app(AppUpdater::class)->currentVersion());
        $current = app(AppUpdater::class)->currentVersion();

        if (version_compare($version, $current, '<=')) {
            $this->info("Uygulama zaten güncel (v{$version}).");

            return self::SUCCESS;
        }

        app(AppUpdater::class)->update($version);

        $this->info("Uygulama güncellendi: v{$current} → v{$version}");

        return self::SUCCESS;
    }
}
