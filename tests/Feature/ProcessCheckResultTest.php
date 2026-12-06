<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\MonitorDailyStat;
use App\Monitoring\CheckResult;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessCheckResultTest extends TestCase
{
    use RefreshDatabase;

    private ProcessCheckResult $processor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->processor = app(ProcessCheckResult::class);
    }

    public function test_failures_open_an_incident_only_after_the_threshold(): void
    {
        $monitor = Monitor::factory()->create([
            'status' => MonitorStatus::Pending,
            'failure_threshold' => 2,
        ]);

        $this->processor->handle($monitor, $this->downResult());

        $monitor->refresh();

        $this->assertSame(MonitorStatus::Pending, $monitor->status);
        $this->assertSame(1, $monitor->consecutive_failures);
        $this->assertDatabaseCount('incidents', 0);

        $this->processor->handle($monitor, $this->downResult());

        $monitor->refresh();

        $this->assertSame(MonitorStatus::Down, $monitor->status);
        $this->assertSame(2, $monitor->consecutive_failures);
        $this->assertDatabaseCount('incidents', 1);
        $this->assertDatabaseHas('incidents', [
            'monitor_id' => $monitor->id,
            'status' => IncidentStatus::Open->value,
            'cause' => 'connection',
        ]);
    }

    public function test_success_resolves_the_open_incident_and_updates_daily_statistics(): void
    {
        $monitor = Monitor::factory()->create([
            'status' => MonitorStatus::Down,
            'failure_threshold' => 1,
            'recovery_threshold' => 2,
        ]);

        $incident = Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'status' => IncidentStatus::Open,
            'started_at' => now()->subMinutes(5),
            'resolved_at' => null,
        ]);

        $this->processor->handle($monitor, CheckResult::up(200, 120));

        $monitor->refresh();
        $incident->refresh();

        $this->assertSame(MonitorStatus::Down, $monitor->status);
        $this->assertSame(1, $monitor->consecutive_successes);
        $this->assertSame(IncidentStatus::Open, $incident->status);

        $this->processor->handle($monitor, CheckResult::up(200, 180));

        $monitor->refresh();
        $incident->refresh();
        $stats = MonitorDailyStat::query()->where('monitor_id', $monitor->id)->sole();

        $this->assertSame(MonitorStatus::Up, $monitor->status);
        $this->assertSame(IncidentStatus::Resolved, $incident->status);
        $this->assertNotNull($incident->resolved_at);
        $this->assertSame(2, $stats->total_checks);
        $this->assertSame(2, $stats->successful_checks);
        $this->assertSame(150, $stats->avg_response_time_ms);
    }

    public function test_repeated_failures_do_not_create_duplicate_open_incidents(): void
    {
        $monitor = Monitor::factory()->create([
            'status' => MonitorStatus::Down,
            'failure_threshold' => 1,
        ]);

        Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'status' => IncidentStatus::Open,
            'started_at' => now()->subMinutes(3),
        ]);

        $this->processor->handle($monitor, $this->downResult());
        $this->processor->handle($monitor, $this->downResult());

        $this->assertDatabaseCount('incidents', 1);
    }

    private function downResult(): CheckResult
    {
        return CheckResult::down(
            cause: 'connection',
            errorMessage: 'Connection timed out.',
            responseTimeMs: 30000,
        );
    }
}
