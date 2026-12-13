<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Jobs\RunMonitorCheck;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\MonitorRegion;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NewMonitorTypesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ssl_monitor_normalizes_host_and_stores_the_expiry_threshold(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->post(route('monitors.store'), [
            'project_id' => $project->id,
            'name' => 'SSL · example.com',
            'type' => 'ssl',
            'url' => 'https://example.com:8443',
            'port' => 8443,
            'ssl_expiry_threshold_days' => 30,
            'interval_seconds' => 3600,
            'timeout_seconds' => 10,
            'failure_threshold' => 2,
            'recovery_threshold' => 1,
            'is_active' => true,
            'verify_ssl' => true,
        ]);

        $monitor = Monitor::query()->where('name', 'SSL · example.com')->sole();

        $response->assertRedirect(route('monitors.show', $monitor));
        $this->assertSame(MonitorType::Ssl, $monitor->type);
        $this->assertSame('example.com', $monitor->url);
        $this->assertSame(8443, $monitor->port);
        $this->assertSame(30, $monitor->ssl_expiry_threshold_days);
        $this->assertSame('GET', $monitor->method);
        $this->assertSame(200, $monitor->expected_status_code);
    }

    public function test_heartbeat_monitor_creation_generates_a_public_ping_url(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->post(route('monitors.store'), [
            'project_id' => $project->id,
            'name' => 'Gece Yedekleme',
            'type' => 'heartbeat',
            'interval_seconds' => 3600,
            'heartbeat_grace_seconds' => 600,
            'timeout_seconds' => 30,
            'failure_threshold' => 1,
            'recovery_threshold' => 1,
            'is_active' => true,
        ]);

        $monitor = Monitor::query()->where('name', 'Gece Yedekleme')->sole();

        $response->assertRedirect(route('monitors.show', $monitor));
        $this->assertSame(MonitorType::Heartbeat, $monitor->type);
        $this->assertNotNull($monitor->heartbeat_token);
        $this->assertSame('', $monitor->url);
        $this->assertSame(600, $monitor->heartbeat_grace_seconds);
        $this->assertTrue($monitor->next_check_at->isFuture());
    }

    public function test_ping_marks_the_heartbeat_as_up_and_schedules_the_next_deadline(): void
    {
        $monitor = Monitor::factory()->heartbeat()->create([
            'status' => MonitorStatus::Pending,
            'last_ping_at' => null,
            'next_check_at' => now()->subMinute(),
            'interval_seconds' => 300,
            'heartbeat_grace_seconds' => 60,
        ]);

        $this->get(route('heartbeat.ping', $monitor->heartbeat_token))
            ->assertOk()
            ->assertSee('OK');

        $monitor->refresh();

        $this->assertSame(MonitorStatus::Up, $monitor->status);
        $this->assertNotNull($monitor->last_ping_at);
        $this->assertSame(1, Check::query()->where('monitor_id', $monitor->id)->count());
        $this->assertTrue($monitor->next_check_at->greaterThan(now()->addSeconds(300)));
    }

    public function test_paused_heartbeat_returns_accepted_without_recording_a_check(): void
    {
        $monitor = Monitor::factory()->heartbeat()->paused()->create([
            'last_ping_at' => null,
        ]);

        $this->get(route('heartbeat.ping', $monitor->heartbeat_token))
            ->assertStatus(202)
            ->assertSee('PAUSED');

        $this->assertSame(0, Check::query()->where('monitor_id', $monitor->id)->count());
        $this->assertNull($monitor->fresh()->last_ping_at);
    }

    public function test_missed_heartbeat_opens_an_incident_and_a_ping_resolves_it(): void
    {
        $monitor = Monitor::factory()->heartbeat()->create([
            'status' => MonitorStatus::Up,
            'failure_threshold' => 1,
            'interval_seconds' => 300,
            'heartbeat_grace_seconds' => 60,
            'last_ping_at' => now()->subMinutes(10),
            'next_check_at' => now()->subMinute(),
        ]);

        $this->artisan('heartbeats:check')->assertSuccessful();

        $monitor->refresh();
        $incident = Incident::query()->where('monitor_id', $monitor->id)->sole();

        $this->assertSame(MonitorStatus::Down, $monitor->status);
        $this->assertNull($monitor->next_check_at);
        $this->assertSame(IncidentStatus::Open, $incident->status);

        $this->get(route('heartbeat.ping', $monitor->heartbeat_token))->assertOk();

        $monitor->refresh();
        $incident->refresh();

        $this->assertSame(MonitorStatus::Up, $monitor->status);
        $this->assertSame(IncidentStatus::Resolved, $incident->status);
        $this->assertNotNull($incident->resolved_at);
    }

    public function test_switching_a_heartbeat_monitor_to_http_schedules_an_immediate_check(): void
    {
        $user = User::factory()->create();
        $monitor = Monitor::factory()->heartbeat()->create([
            'next_check_at' => now()->addHour(),
        ]);

        $response = $this->actingAs($user)
            ->from(route('monitors.show', $monitor))
            ->put(route('monitors.update', $monitor), [
                'project_id' => $monitor->project_id,
                'name' => 'Artık HTTP',
                'type' => 'http',
                'url' => 'https://example.com',
                'method' => 'GET',
                'expected_status_code' => 200,
                'interval_seconds' => 300,
                'timeout_seconds' => 30,
                'failure_threshold' => 2,
                'recovery_threshold' => 1,
                'is_active' => true,
                'verify_ssl' => true,
                'follow_redirects' => true,
            ]);

        $monitor->refresh();

        $response->assertRedirect(route('monitors.show', $monitor));
        $this->assertSame(MonitorType::Http, $monitor->type);
        $this->assertTrue($monitor->next_check_at->lessThanOrEqualTo(now()));
    }

    public function test_switching_an_http_monitor_to_heartbeat_generates_a_ping_token(): void
    {
        $user = User::factory()->create();
        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'heartbeat_token' => null,
        ]);

        $response = $this->actingAs($user)
            ->from(route('monitors.show', $monitor))
            ->put(route('monitors.update', $monitor), [
                'project_id' => $monitor->project_id,
                'name' => 'Artık Heartbeat',
                'type' => 'heartbeat',
                'interval_seconds' => 3600,
                'heartbeat_grace_seconds' => 600,
                'timeout_seconds' => 30,
                'failure_threshold' => 2,
                'recovery_threshold' => 1,
                'is_active' => true,
            ]);

        $monitor->refresh();

        $response->assertRedirect(route('monitors.show', $monitor));
        $this->assertSame(MonitorType::Heartbeat, $monitor->type);
        $this->assertNotNull($monitor->heartbeat_token);
        $this->assertTrue($monitor->next_check_at->isFuture());
    }

    public function test_dispatch_skips_heartbeat_monitors(): void
    {
        Queue::fake();

        $http = Monitor::factory()->create([
            'status' => MonitorStatus::Up,
            'next_check_at' => now()->subMinute(),
        ]);
        $heartbeat = Monitor::factory()->heartbeat()->create([
            'next_check_at' => now()->subMinute(),
        ]);

        $this->artisan('monitors:dispatch')->assertSuccessful();

        Queue::assertPushed(
            RunMonitorCheck::class,
            fn (RunMonitorCheck $job): bool => $job->monitor->id === $http->id,
        );
        Queue::assertNotPushed(
            RunMonitorCheck::class,
            fn (RunMonitorCheck $job): bool => $job->monitor->id === $heartbeat->id,
        );
    }

    public function test_dispatch_only_runs_local_regions_in_app(): void
    {
        Queue::fake();

        $remoteOnly = Monitor::factory()->create([
            'status' => MonitorStatus::Up,
            'next_check_at' => now()->subMinute(),
        ]);
        MonitorRegion::factory()->create([
            'monitor_id' => $remoteOnly->id,
            'code' => 'eu',
            'is_active' => true,
        ]);

        $local = Monitor::factory()->create([
            'status' => MonitorStatus::Up,
            'next_check_at' => now()->subMinute(),
        ]);
        MonitorRegion::factory()->create([
            'monitor_id' => $local->id,
            'code' => 'local',
            'is_active' => true,
        ]);

        $plain = Monitor::factory()->create([
            'status' => MonitorStatus::Up,
            'next_check_at' => now()->subMinute(),
        ]);

        $this->artisan('monitors:dispatch')->assertSuccessful();

        Queue::assertNotPushed(
            RunMonitorCheck::class,
            fn (RunMonitorCheck $job): bool => $job->monitor->id === $remoteOnly->id,
        );
        Queue::assertPushed(
            RunMonitorCheck::class,
            fn (RunMonitorCheck $job): bool => $job->monitor->id === $local->id && $job->region?->code === 'local',
        );
        Queue::assertPushed(
            RunMonitorCheck::class,
            fn (RunMonitorCheck $job): bool => $job->monitor->id === $plain->id && $job->region === null,
        );
    }
}
