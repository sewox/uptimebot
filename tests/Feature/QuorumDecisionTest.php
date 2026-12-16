<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\MonitorRegion;
use App\Monitoring\CheckResult;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class QuorumDecisionTest extends TestCase
{
    use RefreshDatabase;

    private function downResult(): CheckResult
    {
        return CheckResult::down('status_code', 'Remote returned 503.', 503, 120);
    }

    private function upResult(): CheckResult
    {
        return CheckResult::up(200, 50);
    }

    public function test_tied_regions_decide_up_and_do_not_touch_counters_until_decided(): void
    {
        $monitor = Monitor::factory()->create([
            'status' => 'up',
            'interval_seconds' => 3600,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
            'failure_threshold' => 1,
            'recovery_threshold' => 1,
        ]);
        $local = MonitorRegion::factory()->create(['monitor_id' => $monitor->id, 'code' => 'local', 'is_active' => true]);
        $eu = MonitorRegion::factory()->create(['monitor_id' => $monitor->id, 'code' => 'eu', 'is_active' => true]);

        $processor = app(ProcessCheckResult::class);

        $processor->handle($monitor, $this->downResult(), $local);

        $this->assertSame(0, $monitor->refresh()->consecutive_failures);
        $this->assertDatabaseCount('incidents', 0);

        $processor->handle($monitor, $this->upResult(), $eu);

        $monitor->refresh();
        $this->assertSame(1, $monitor->consecutive_successes);
        $this->assertSame(0, $monitor->consecutive_failures);
        $this->assertDatabaseCount('incidents', 0);
        $this->assertDatabaseHas('monitor_check_decisions', [
            'monitor_id' => $monitor->id,
            'result_status' => 'up',
        ]);
    }

    public function test_majority_down_opens_incident_once(): void
    {
        $monitor = Monitor::factory()->create([
            'status' => 'up',
            'interval_seconds' => 3600,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
            'failure_threshold' => 1,
            'recovery_threshold' => 1,
        ]);

        $regions = collect(['local', 'eu', 'us'])->map(
            fn (string $code): MonitorRegion => MonitorRegion::factory()->create([
                'monitor_id' => $monitor->id,
                'code' => $code,
                'is_active' => true,
            ]),
        );

        $processor = app(ProcessCheckResult::class);

        $processor->handle($monitor, $this->downResult(), $regions[0]);
        $processor->handle($monitor, $this->downResult(), $regions[1]);

        $this->assertDatabaseCount('incidents', 0);

        $processor->handle($monitor, $this->upResult(), $regions[2]);

        $this->assertSame('down', $monitor->refresh()->status->value);
        $this->assertDatabaseCount('incidents', 1);
        $this->assertDatabaseHas('monitor_check_decisions', [
            'monitor_id' => $monitor->id,
            'result_status' => 'down',
        ]);
    }

    public function test_expired_bucket_is_decided_by_flush_command(): void
    {
        $monitor = Monitor::factory()->create([
            'status' => 'up',
            'interval_seconds' => 3600,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
            'failure_threshold' => 1,
            'recovery_threshold' => 1,
        ]);
        $local = MonitorRegion::factory()->create(['monitor_id' => $monitor->id, 'code' => 'local', 'is_active' => true]);
        MonitorRegion::factory()->create(['monitor_id' => $monitor->id, 'code' => 'eu', 'is_active' => true]);

        app(ProcessCheckResult::class)->handle($monitor, $this->downResult(), $local);

        $this->assertSame(0, $monitor->refresh()->consecutive_failures);

        $this->travel(3720)->seconds();

        Artisan::call('checks:decide');

        $this->assertSame(1, $monitor->refresh()->consecutive_failures);
        $this->assertDatabaseHas('monitor_check_decisions', [
            'monitor_id' => $monitor->id,
            'result_status' => 'down',
        ]);
    }
}
