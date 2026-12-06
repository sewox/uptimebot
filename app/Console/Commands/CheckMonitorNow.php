<?php

namespace App\Console\Commands;

use App\Models\Monitor;
use App\Monitoring\MonitorChecker;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Console\Command;

class CheckMonitorNow extends Command
{
    protected $signature = 'monitors:check {monitor : Monitör ID}';

    protected $description = 'Bir monitörü hemen kontrol eder';

    public function handle(MonitorChecker $checker, ProcessCheckResult $processor): int
    {
        $monitor = Monitor::find($this->argument('monitor'));

        if ($monitor === null) {
            $this->error('Monitör bulunamadı.');

            return self::FAILURE;
        }

        $result = $checker->check($monitor);
        $processor->handle($monitor, $result);
        $monitor->refresh();

        $this->info(sprintf(
            '%s: %s%s%s',
            $monitor->name,
            $result->status->label(),
            $result->responseTimeMs !== null ? " ({$result->responseTimeMs} ms)" : '',
            $result->errorMessage !== null ? ' - '.$result->errorMessage : '',
        ));

        return $result->status->value === 'up' ? self::SUCCESS : self::FAILURE;
    }
}
