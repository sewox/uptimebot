<?php

namespace App\Console\Commands;

use App\Jobs\RunMonitorCheck;
use App\Models\Agent;
use App\Models\Monitor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class DispatchMonitorChecks extends Command
{
    protected $signature = 'monitors:dispatch';

    protected $description = 'Zamanı gelen monitör kontrollerini kuyruğa ekler';

    public function handle(): int
    {
        $dispatched = 0;

        Monitor::query()
            ->due()
            ->orderBy('id')
            ->chunkById(100, function ($monitors) use (&$dispatched): void {
                foreach ($monitors as $monitor) {
                    $monitor->forceFill([
                        'next_check_at' => now()->addSeconds($monitor->interval_seconds),
                    ])->save();

                    $regions = $monitor->regions()->where('is_active', true)->orderBy('id')->get();

                    if ($regions->isEmpty()) {
                        RunMonitorCheck::dispatch($monitor);
                        $dispatched++;

                        continue;
                    }

                    // Local regions run here; other regions are served by probe agents.
                    foreach ($regions as $region) {
                        if (in_array($region->code, Agent::LOCAL_CODES, true)) {
                            RunMonitorCheck::dispatch($monitor, $region);
                            $dispatched++;
                        }
                    }
                }
            });

        Cache::put('scheduler:last-dispatch-at', now()->toIso8601String());

        $this->info("{$dispatched} monitör kontrolü kuyruğa eklendi.");

        return self::SUCCESS;
    }
}
