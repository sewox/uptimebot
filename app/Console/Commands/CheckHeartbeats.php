<?php

namespace App\Console\Commands;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CheckHeartbeats extends Command
{
    protected $signature = 'heartbeats:check';

    protected $description = 'Zamanında ping almayan heartbeat monitörlerini kontrol eder';

    public function handle(ProcessCheckResult $processor): int
    {
        $missed = 0;

        Monitor::query()
            ->heartbeats()
            ->where('is_active', true)
            ->whereNotNull('next_check_at')
            ->where('next_check_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($monitors) use ($processor, &$missed): void {
                foreach ($monitors as $monitor) {
                    if ($monitor->status === MonitorStatus::Down) {
                        $monitor->forceFill(['next_check_at' => null])->save();

                        continue;
                    }

                    $message = $monitor->last_ping_at === null
                        ? __('Heartbeat monitörü henüz hiç ping almadı.')
                        : __('Beklenen ping zamanında alınmadı. Son ping: :time.', ['time' => $monitor->last_ping_at->format('d.m.Y H:i:s')]);

                    $processor->handle($monitor, CheckResult::down('heartbeat', $message));
                    $monitor->refresh();

                    $monitor->forceFill([
                        'next_check_at' => $monitor->status === MonitorStatus::Down
                            ? null
                            : now()->addSeconds($monitor->interval_seconds),
                    ])->save();

                    $missed++;
                }
            });

        Cache::put('scheduler:last-heartbeat-check-at', now()->toIso8601String());

        $this->info("{$missed} heartbeat kontrolü işlendi.");

        return self::SUCCESS;
    }
}
