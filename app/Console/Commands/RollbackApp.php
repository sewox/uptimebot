<?php

namespace App\Console\Commands;

use App\Support\AppUpdater;
use Illuminate\Console\Command;

class RollbackApp extends Command
{
    protected $signature = 'app:rollback {version?}';

    protected $description = 'Uygulamayı belirtilen sürümde geri alır';

    public function handle(): int
    {
        $version = $this->argument('version') ?? app(AppUpdater::class)->previousVersion();

        if ($version === null) {
            $this->error('Geri alınacak sürüm belirtilmedi.');

            return self::FAILURE;
        }

        app(AppUpdater::class)->rollback((string) $version);

        $this->info("Uygulama geri alındı: v{$version}");

        return self::SUCCESS;
    }
}
