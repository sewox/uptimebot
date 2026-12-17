<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Models\Project;
use App\Models\User;
use App\Monitoring\MonitorChecker;
use App\Support\DockerClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DockerMonitorTest extends TestCase
{
    use RefreshDatabase;

    private function checkerReturning(?array $inspect): MonitorChecker
    {
        return new class($inspect) extends MonitorChecker
        {
            public function __construct(private readonly ?array $inspect) {}

            /**
             * @return array<string, mixed>|null
             */
            protected function dockerInspect(?string $endpoint, string $container): ?array
            {
                return $this->inspect;
            }
        };
    }

    private function dockerMonitor(array $overrides = []): Monitor
    {
        return Monitor::factory()->create(array_merge([
            'type' => MonitorType::Docker,
            'url' => '',
            'docker_endpoint' => 'unix:///var/run/docker.sock',
            'docker_container' => 'api',
            'docker_expected_status' => 'running',
        ], $overrides));
    }

    public function test_running_container_is_up(): void
    {
        $monitor = $this->dockerMonitor();

        $result = $this->checkerReturning(['State' => ['Status' => 'running']])->check($monitor);

        $this->assertSame(MonitorStatus::Up, $result->status);
    }

    public function test_exited_container_is_down_when_running_expected(): void
    {
        $monitor = $this->dockerMonitor();

        $result = $this->checkerReturning(['State' => ['Status' => 'exited']])->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('docker_status_mismatch', $result->cause);
    }

    public function test_missing_container_is_down(): void
    {
        $monitor = $this->dockerMonitor();

        $result = $this->checkerReturning(null)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('docker_container_missing', $result->cause);
    }

    public function test_unhealthy_container_is_down_even_when_running(): void
    {
        $monitor = $this->dockerMonitor();

        $result = $this->checkerReturning([
            'State' => ['Status' => 'running', 'Health' => ['Status' => 'unhealthy']],
        ])->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('docker_unhealthy', $result->cause);
    }

    public function test_docker_monitor_can_be_created(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $this->actingAs($user)->post(route('monitors.store'), [
            'project_id' => $project->id,
            'name' => 'API Container',
            'type' => 'docker',
            'url' => '',
            'docker_endpoint' => 'unix:///var/run/docker.sock',
            'docker_container' => 'api',
            'docker_expected_status' => 'running',
            'interval_seconds' => 300,
            'timeout_seconds' => 10,
            'failure_threshold' => 2,
            'recovery_threshold' => 1,
            'is_active' => true,
            'notification_channels' => [],
            'tags' => '',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('monitors', [
            'name' => 'API Container',
            'type' => 'docker',
            'docker_container' => 'api',
            'docker_expected_status' => 'running',
        ]);
    }

    public function test_containers_page_lists_docker_containers(): void
    {
        $fake = new class extends DockerClient
        {
            public function listContainers(bool $all = true): array
            {
                return [[
                    'Id' => 'abc123def456789',
                    'Names' => ['/api'],
                    'Image' => 'myapp:latest',
                    'State' => 'running',
                    'Status' => 'Up 2 hours (healthy)',
                    'Created' => 1736500000,
                ]];
            }
        };
        app()->instance(DockerClient::class, $fake);

        $this->actingAs(User::factory()->create())
            ->get(route('containers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Containers/Index')
                ->where('containers.0.name', 'api')
                ->where('containers.0.state', 'running')
                ->where('error', null)
            );
    }
}
