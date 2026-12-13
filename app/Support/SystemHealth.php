<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SystemHealth
{
    /**
     * @return array<string, mixed>
     */
    public static function snapshot(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'database' => self::databaseStatus(),
            'cache' => self::cacheStatus(),
            'queue' => self::queueStatus(),
            'scheduler' => self::schedulerStatus(),
            'disk_free_mb' => self::diskFreeMb(),
            'storage_link' => is_link(public_path('storage')),
        ];
    }

    /**
     * @return array{ok: bool, pending_jobs: int|null, failed_jobs: int|null}
     */
    private static function queueStatus(): array
    {
        try {
            return [
                'ok' => true,
                'pending_jobs' => Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : null,
                'failed_jobs' => Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : null,
            ];
        } catch (\Throwable) {
            return ['ok' => false, 'pending_jobs' => null, 'failed_jobs' => null];
        }
    }

    /**
     * @return array{ok: bool}
     */
    private static function databaseStatus(): array
    {
        try {
            DB::select('select 1');

            return ['ok' => true];
        } catch (\Throwable) {
            return ['ok' => false];
        }
    }

    /**
     * @return array{ok: bool}
     */
    private static function cacheStatus(): array
    {
        try {
            Cache::put('health:probe', '1', 10);

            return ['ok' => Cache::get('health:probe') === '1'];
        } catch (\Throwable) {
            return ['ok' => false];
        }
    }

    /**
     * @return array{last_dispatch_at: string|null, last_heartbeat_check_at: string|null}
     */
    private static function schedulerStatus(): array
    {
        return [
            'last_dispatch_at' => Cache::get('scheduler:last-dispatch-at'),
            'last_heartbeat_check_at' => Cache::get('scheduler:last-heartbeat-check-at'),
        ];
    }

    private static function diskFreeMb(): ?int
    {
        $free = @disk_free_space(storage_path());

        return $free === false ? null : (int) round($free / 1024 / 1024);
    }
}
