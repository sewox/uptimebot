<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Jobs\RunMonitorCheck;
use App\Models\Check;
use App\Models\Monitor;
use App\Monitoring\MonitorChecker;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RunMonitorCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_stores_the_check_and_updates_the_monitor(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('ok', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'url' => 'https://example.com',
            'status' => MonitorStatus::Pending,
        ]);

        $job = new RunMonitorCheck($monitor);
        $job->handle(app(MonitorChecker::class), app(ProcessCheckResult::class));

        $monitor->refresh();

        $this->assertSame(MonitorStatus::Up, $monitor->status);
        $this->assertNotNull($monitor->last_checked_at);
        $this->assertSame(200, $monitor->last_status_code);
        $this->assertSame(1, Check::query()->where('monitor_id', $monitor->id)->count());
        $this->assertDatabaseHas('monitor_daily_stats', [
            'monitor_id' => $monitor->id,
            'total_checks' => 1,
            'successful_checks' => 1,
        ]);
    }

    public function test_job_does_nothing_for_a_paused_monitor(): void
    {
        Http::fake();

        $monitor = Monitor::factory()->paused()->create();

        $job = new RunMonitorCheck($monitor);
        $job->handle(app(MonitorChecker::class), app(ProcessCheckResult::class));

        $this->assertDatabaseCount('checks', 0);
        Http::assertNothingSent();
    }
}
