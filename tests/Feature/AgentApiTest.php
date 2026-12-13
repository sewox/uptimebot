<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Monitor;
use App\Models\MonitorRegion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AgentApiTest extends TestCase
{
    use RefreshDatabase;

    private function agentToken(Agent $agent): array
    {
        return ['Authorization' => 'Bearer '.$agent->rawToken];
    }

    private function makeAgent(array $regions = ['eu']): Agent
    {
        $raw = Str::random(48);
        $agent = Agent::factory()->create([
            'regions' => $regions,
            'token_hash' => hash('sha256', $raw),
        ]);
        $agent->rawToken = $raw;

        return $agent;
    }

    public function test_checks_endpoint_returns_only_assigned_region_monitors(): void
    {
        $agent = $this->makeAgent(['eu']);

        $euMonitor = Monitor::factory()->up()->create(['name' => 'EU Monitor']);
        MonitorRegion::factory()->create(['monitor_id' => $euMonitor->id, 'code' => 'eu', 'is_active' => true]);

        $usMonitor = Monitor::factory()->up()->create(['name' => 'US Monitor']);
        MonitorRegion::factory()->create(['monitor_id' => $usMonitor->id, 'code' => 'us', 'is_active' => true]);

        Monitor::factory()->up()->create(['name' => 'Local Monitor']);

        $this->getJson('/api/v1/agent/checks', $this->agentToken($agent))
            ->assertOk()
            ->assertJsonPath('checks.0.monitor_id', $euMonitor->id)
            ->assertJsonPath('checks.0.region_code', 'eu')
            ->assertJsonCount(1, 'checks');

        $this->assertNotNull($agent->refresh()->last_seen_at);
    }

    public function test_agent_token_is_required(): void
    {
        $this->getJson('/api/v1/agent/checks')->assertUnauthorized();
        $this->getJson('/api/v1/agent/checks', ['Authorization' => 'Bearer bogus'])->assertUnauthorized();
    }

    public function test_agent_result_is_recorded_with_agent_and_region(): void
    {
        $agent = $this->makeAgent(['eu']);
        $monitor = Monitor::factory()->create([
            'name' => 'Agent Monitor',
            'status' => 'pending',
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
            'failure_threshold' => 2,
            'recovery_threshold' => 1,
        ]);
        $region = MonitorRegion::factory()->create([
            'monitor_id' => $monitor->id,
            'code' => 'eu',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/agent/results', [
            'results' => [[
                'monitor_id' => $monitor->id,
                'region_code' => 'eu',
                'status' => 'down',
                'status_code' => 503,
                'response_time_ms' => 120,
                'error_message' => 'Agent saw 503.',
                'cause' => 'status_code',
            ]],
        ], $this->agentToken($agent))
            ->assertOk()
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('skipped', 0);

        $this->assertDatabaseHas('checks', [
            'monitor_id' => $monitor->id,
            'region_id' => $region->id,
            'agent_id' => $agent->id,
            'status' => 'down',
            'status_code' => 503,
        ]);
        $this->assertSame(1, $monitor->refresh()->consecutive_failures);
    }

    public function test_agent_result_for_unassigned_region_is_skipped(): void
    {
        $agent = $this->makeAgent(['eu']);
        $monitor = Monitor::factory()->up()->create();
        MonitorRegion::factory()->create(['monitor_id' => $monitor->id, 'code' => 'us', 'is_active' => true]);

        $this->postJson('/api/v1/agent/results', [
            'results' => [[
                'monitor_id' => $monitor->id,
                'region_code' => 'us',
                'status' => 'up',
                'response_time_ms' => 10,
            ]],
        ], $this->agentToken($agent))
            ->assertOk()
            ->assertJsonPath('processed', 0)
            ->assertJsonPath('skipped', 1);

        $this->assertDatabaseCount('checks', 0);
    }

    public function test_admin_can_create_agent_from_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('settings.agents.store'), [
            'name' => 'Frankfurt',
            'regions' => 'eu, de',
        ])
            ->assertRedirect()
            ->assertSessionHas('agent_token_plain');

        $agent = Agent::query()->where('name', 'Frankfurt')->sole();
        $this->assertSame(['eu', 'de'], $agent->regions);
        $this->assertNotSame(session('agent_token_plain'), $agent->token_hash);
    }
}
