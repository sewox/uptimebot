<?php

namespace Tests\Feature;

use App\Jobs\RunMonitorCheck;
use App\Models\ApiToken;
use App\Models\Monitor;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiWriteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, string>|null  $scopes
     */
    private function token(User $user, ?array $scopes = ['read', 'write'], ?\DateTimeInterface $expiresAt = null): array
    {
        $raw = Str::random(48);

        ApiToken::query()->create([
            'user_id' => $user->id,
            'name' => 'test-token',
            'token_hash' => hash('sha256', $raw),
            'scopes' => $scopes,
            'expires_at' => $expiresAt,
        ]);

        return ['Authorization' => 'Bearer '.$raw];
    }

    /**
     * @return array<string, mixed>
     */
    private function monitorPayload(Project $project): array
    {
        return [
            'project_id' => $project->id,
            'name' => 'API Monitor',
            'type' => 'http',
            'url' => 'https://api.example.com/health',
            'method' => 'GET',
            'expected_status_code' => 200,
            'interval_seconds' => 300,
            'timeout_seconds' => 10,
            'failure_threshold' => 2,
            'recovery_threshold' => 1,
            'is_active' => true,
            'verify_ssl' => true,
            'follow_redirects' => true,
            'notification_channels' => [],
            'tags' => 'prod, kritik',
        ];
    }

    public function test_read_token_can_read_but_not_write(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $headers = $this->token($user, ['read']);

        $this->getJson('/api/v1/monitors', $headers)->assertOk();

        $this->postJson('/api/v1/monitors', $this->monitorPayload($project), $headers)
            ->assertForbidden();

        $this->assertDatabaseMissing('monitors', ['name' => 'API Monitor']);
    }

    public function test_legacy_token_without_scopes_is_read_only(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $headers = $this->token($user, null);

        $this->getJson('/api/v1/monitors', $headers)->assertOk();

        $this->postJson('/api/v1/monitors', $this->monitorPayload($project), $headers)
            ->assertForbidden();
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $headers = $this->token($user, ['read'], now()->subDay());

        $this->getJson('/api/v1/monitors', $headers)->assertUnauthorized();
    }

    public function test_write_token_creates_updates_checks_and_deletes_monitor(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $project = Project::factory()->create();
        $headers = $this->token($user);

        $created = $this->postJson('/api/v1/monitors', $this->monitorPayload($project), $headers)
            ->assertCreated()
            ->assertJsonPath('data.name', 'API Monitor');

        $id = $created->json('data.id');

        $this->assertSame(['kritik', 'prod'], Monitor::query()->findOrFail($id)->tags()->orderBy('name')->pluck('name')->all());

        $this->putJson('/api/v1/monitors/'.$id, $this->monitorPayload($project), $headers)
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        $this->postJson('/api/v1/monitors/'.$id.'/check', [], $headers)
            ->assertAccepted();

        Queue::assertPushed(RunMonitorCheck::class);

        $this->deleteJson('/api/v1/monitors/'.$id, [], $headers)->assertOk();

        $this->assertDatabaseMissing('monitors', ['id' => $id]);
    }

    public function test_export_and_import_roundtrip(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['name' => 'Acme']);
        $monitor = Monitor::factory()->up()->create([
            'project_id' => $project->id,
            'name' => 'Exported',
            'type' => 'http',
            'url' => 'https://api.example.com/health',
        ]);
        $monitor->tags()->attach(Tag::factory()->create(['name' => 'prod']));
        $headers = $this->token($user);

        $export = $this->getJson('/api/v1/monitors/export', $headers)
            ->assertOk()
            ->json('data');

        $this->assertNotEmpty($export);
        $this->assertArrayNotHasKey('auth_password', $export[0]);

        $monitor->delete();
        Tag::query()->where('name', 'prod')->delete();

        $this->postJson('/api/v1/monitors/import', ['monitors' => $export], $headers)
            ->assertCreated()
            ->assertJsonPath('created', 1)
            ->assertJsonPath('failed', []);

        $restored = Monitor::query()->where('name', 'Exported')->sole();
        $this->assertSame('Acme', $restored->project->name);
        $this->assertSame(['prod'], $restored->tags()->pluck('name')->all());
    }

    public function test_import_reports_invalid_items_without_stopping(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $headers = $this->token($user);

        $valid = $this->monitorPayload($project);
        $valid['name'] = 'Valid Import';
        $invalid = $valid;
        $invalid['name'] = 'Invalid Import';
        $invalid['type'] = 'bogus';

        $this->postJson('/api/v1/monitors/import', ['monitors' => [$invalid, $valid]], $headers)
            ->assertCreated()
            ->assertJsonPath('created', 1)
            ->assertJsonCount(1, 'failed')
            ->assertJsonPath('failed.0.index', 0);

        $this->assertDatabaseHas('monitors', ['name' => 'Valid Import']);
        $this->assertDatabaseMissing('monitors', ['name' => 'Invalid Import']);
    }

    public function test_project_can_be_created_via_api(): void
    {
        $user = User::factory()->create();
        $headers = $this->token($user);

        $this->postJson('/api/v1/projects', ['name' => 'New Project'], $headers)
            ->assertCreated()
            ->assertJsonPath('data.name', 'New Project');

        $this->getJson('/api/v1/projects', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.name', 'New Project');
    }

    public function test_api_token_creation_stores_scopes(): void
    {
        $user = User::factory()->create();
        $headers = $this->token($user);

        $this->postJson('/api/v1/tokens', [
            'name' => 'scoped',
            'scopes' => ['read', 'write'],
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('scopes', ['read', 'write']);
    }
}
