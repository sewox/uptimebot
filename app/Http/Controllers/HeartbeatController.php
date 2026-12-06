<?php

namespace App\Http\Controllers;

use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Http\Response;

class HeartbeatController extends Controller
{
    public function __invoke(string $token, ProcessCheckResult $processor): Response
    {
        $monitor = Monitor::query()
            ->where('heartbeat_token', $token)
            ->where('type', MonitorType::Heartbeat->value)
            ->first();

        abort_if($monitor === null, 404);

        if (! $monitor->is_active) {
            return response("PAUSED\n", 202)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $processor->handle($monitor, CheckResult::up(null, null));

        $monitor->refresh();
        $monitor->forceFill([
            'last_ping_at' => now(),
            'next_check_at' => now()->addSeconds(
                $monitor->interval_seconds + $monitor->heartbeat_grace_seconds,
            ),
        ])->save();

        return response("OK\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
