<?php

namespace Tests\Feature;

use App\Jobs\RunMonitorCheck;
use App\Models\Monitor;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use App\Models\UserSavedView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MonitorOrganizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Project $project, array $overrides = []): array
    {
        return array_merge([
            'project_id' => $project->id,
            'name' => 'Acme API',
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
            'tags' => '',
        ], $overrides);
    }

    public function test_monitor_tags_are_synced_and_normalized_on_create(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $this->actingAs($user)->post(
            route('monitors.store'),
            $this->payload($project, ['tags' => ' Prod, kritik, prod, #web ']),
        )->assertRedirect()->assertSessionHasNoErrors();

        $monitor = Monitor::query()->where('name', 'Acme API')->sole();

        $this->assertSame(['kritik', 'prod', 'web'], $monitor->tags()->orderBy('name')->pluck('name')->all());
        $this->assertDatabaseHas('tags', ['name' => 'prod']);
    }

    public function test_monitors_can_be_filtered_by_tag(): void
    {
        $user = User::factory()->create();
        $tagged = Monitor::factory()->up()->create(['name' => 'Tagged']);
        $tagged->tags()->attach(Tag::factory()->create(['name' => 'prod']));
        Monitor::factory()->up()->create(['name' => 'Untagged']);

        $this->actingAs($user)
            ->get(route('monitors.index', ['tag' => 'prod']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Monitors/Index')
                ->has('monitors', 1)
                ->where('monitors.0.name', 'Tagged')
                ->where('filters.tag', 'prod')
            );
    }

    public function test_bulk_pause_and_resume(): void
    {
        $user = User::factory()->create();
        $a = Monitor::factory()->up()->create();
        $b = Monitor::factory()->up()->create();

        $this->actingAs($user)->post(route('monitors.bulk'), [
            'action' => 'pause',
            'monitor_ids' => [$a->id, $b->id],
        ])->assertSessionHas('success');

        $this->assertFalse($a->refresh()->is_active);
        $this->assertFalse($b->refresh()->is_active);
        $this->assertNull($a->next_check_at);

        $this->actingAs($user)->post(route('monitors.bulk'), [
            'action' => 'resume',
            'monitor_ids' => [$a->id, $b->id],
        ])->assertSessionHas('success');

        $this->assertTrue($a->refresh()->is_active);
        $this->assertNotNull($a->next_check_at);
    }

    public function test_bulk_check_dispatches_only_active_non_heartbeat_monitors(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $http = Monitor::factory()->up()->create(['type' => 'http']);
        $heartbeat = Monitor::factory()->up()->create(['type' => 'heartbeat']);
        $paused = Monitor::factory()->paused()->create(['type' => 'http']);

        $this->actingAs($user)->post(route('monitors.bulk'), [
            'action' => 'check',
            'monitor_ids' => [$http->id, $heartbeat->id, $paused->id],
        ])->assertSessionHas('success');

        Queue::assertPushed(RunMonitorCheck::class, 1);
    }

    public function test_bulk_assign_project_and_delete(): void
    {
        $user = User::factory()->create();
        $target = Project::factory()->create();
        $a = Monitor::factory()->up()->create();
        $b = Monitor::factory()->up()->create();

        $this->actingAs($user)->post(route('monitors.bulk'), [
            'action' => 'assign_project',
            'monitor_ids' => [$a->id, $b->id],
            'project_id' => $target->id,
        ])->assertSessionHas('success');

        $this->assertSame($target->id, $a->refresh()->project_id);

        $this->actingAs($user)->post(route('monitors.bulk'), [
            'action' => 'delete',
            'monitor_ids' => [$a->id],
        ])->assertSessionHas('success');

        $this->assertDatabaseMissing('monitors', ['id' => $a->id]);
        $this->assertDatabaseHas('monitors', ['id' => $b->id]);
    }

    public function test_saved_views_are_private_to_their_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $view = UserSavedView::factory()->create(['user_id' => $user->id]);

        $this->actingAs($other)
            ->delete(route('monitors.saved-views.destroy', $view))
            ->assertNotFound();

        $this->actingAs($user)
            ->post(route('monitors.saved-views.store'), [
                'name' => 'Kesintiler',
                'filters' => ['status' => 'down', 'tag' => 'prod'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_saved_views', [
            'user_id' => $user->id,
            'name' => 'Kesintiler',
        ]);

        $this->actingAs($user)
            ->delete(route('monitors.saved-views.destroy', $view))
            ->assertRedirect();
    }

    public function test_user_preferences_are_updated_and_whitelisted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('preferences.update'), [
            'key' => 'monitors_grouped',
            'value' => false,
        ]);

        $this->assertFalse($user->refresh()->preferences['monitors_grouped']);

        $this->actingAs($user)->post(route('preferences.update'), [
            'key' => 'not_allowed',
            'value' => true,
        ])->assertSessionHasErrors('key');

        $this->assertArrayNotHasKey('not_allowed', $user->refresh()->preferences ?? []);
    }
}
