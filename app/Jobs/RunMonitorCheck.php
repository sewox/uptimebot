<?php

namespace App\Jobs;

use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Models\MonitorRegion;
use App\Monitoring\MonitorChecker;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunMonitorCheck implements ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public Monitor $monitor, public ?MonitorRegion $region = null) {}

    public function uniqueId(): string
    {
        return 'monitor-'.$this->monitor->id.'-'.$this->region?->id;
    }

    public function handle(MonitorChecker $checker, ProcessCheckResult $processor): void
    {
        $monitor = $this->monitor->fresh();

        if ($monitor === null || ! $monitor->is_active) {
            return;
        }

        if ($monitor->type === MonitorType::Heartbeat) {
            return;
        }

        $processor->handle($monitor, $checker->check($monitor), $this->region);
    }
}
