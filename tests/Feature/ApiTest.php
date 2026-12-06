<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requires_an_api_token(): void
    {
        $this->getJson('/api/v1/monitors')
            ->assertStatus(401);
    }

    public function test_monitor_can_be_listed_with_a_valid_api_token(): void
    {
        $user = User::factory()->create();
        Monitor::factory()->create();

        $rawToken = Str::random(48);
        ApiToken::query()->create([
            'user_id' => $user->id,
            'name' => 'ci-token',
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => null,
        ]);

        $this->getJson('/api/v1/monitors', [
            'X-API-TOKEN' => $rawToken,
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'type', 'status']]]);

        $this->getJson('/api/v1/monitors/1', [
            'X-API-TOKEN' => $rawToken,
        ])->assertOk();
    }

    public function test_incidents_can_be_listed_with_monitor_filter(): void
    {
        $monitor = Monitor::factory()->create();
        Incident::factory()->create(['monitor_id' => $monitor->id]);

        $rawToken = Str::random(48);
        ApiToken::query()->create([
            'user_id' => User::factory()->create()->id,
            'name' => 'incident-token',
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => null,
        ]);

        $this->getJson('/api/v1/incidents?monitor_id='.$monitor->id, [
            'X-API-TOKEN' => $rawToken,
        ])
            ->assertOk()
            ->assertJsonPath('data.0.monitor_id', $monitor->id);
    }

    public function test_api_token_can_be_created_listed_and_deleted(): void
    {
        $user = User::factory()->create();
        $adminToken = Str::random(48);
        ApiToken::query()->create([
            'user_id' => $user->id,
            'name' => 'admin-token',
            'token_hash' => hash('sha256', $adminToken),
            'expires_at' => null,
        ]);

        $created = $this->postJson('/api/v1/tokens', [
            'name' => 'deploy-token',
            'expires_at' => null,
        ], [
            'X-API-TOKEN' => $adminToken,
        ])->assertStatus(201)->getData(true);

        $createdTokenId = (int) ($created['id'] ?? 0);
        $tokenValue = (string) ($created['token'] ?? '');

        $this->assertNotEmpty($tokenValue);

        $this->getJson('/api/v1/tokens', [
            'X-API-TOKEN' => $adminToken,
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name']]]);

        $this->deleteJson('/api/v1/tokens/'.$createdTokenId, [], [
            'X-API-TOKEN' => $adminToken,
        ])->assertOk();

        $this->getJson('/api/v1/tokens', [
            'X-API-TOKEN' => $adminToken,
        ])
            ->assertOk()
            ->assertJson(['data' => []]);
    }
}
