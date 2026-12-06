<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitorManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('monitors.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_create_a_monitor_with_notification_channels(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $channel = NotificationChannel::factory()->create();

        $response = $this->actingAs($user)->post(route('monitors.store'), [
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
            'notification_channels' => [$channel->id],
        ]);

        $monitor = Monitor::query()->where('name', 'Acme API')->sole();

        $response->assertRedirect(route('monitors.show', $monitor));
        $response->assertSessionHas('success');

        $this->assertSame($project->id, $monitor->project_id);
        $this->assertSame(300, $monitor->interval_seconds);
        $this->assertNotNull($monitor->next_check_at);
        $this->assertDatabaseHas('monitor_notification_channel', [
            'monitor_id' => $monitor->id,
            'notification_channel_id' => $channel->id,
        ]);
    }

    public function test_authenticated_users_can_create_an_http_monitor_with_advanced_checks(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->post(route('monitors.store'), [
            'project_id' => $project->id,
            'name' => 'API Gateway',
            'type' => 'http',
            'url' => 'https://api.example.com/health',
            'method' => 'POST',
            'expected_status_code' => 200,
            'headers' => [
                'X-Custom-Token' => 'secret-token',
            ],
            'auth_type' => 'basic',
            'auth_username' => 'monitor-user',
            'auth_password' => 'secret-pass',
            'post_body' => [
                ['status' => 'ok'],
            ],
            'max_response_time_ms' => 2000,
            'expected_body' => 'healthy',
            'expected_body_regex' => '/healthy/',
            'sla_percentage' => 99.9,
            'interval_seconds' => 300,
            'timeout_seconds' => 10,
            'failure_threshold' => 2,
            'recovery_threshold' => 1,
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $monitor = Monitor::query()->where('name', 'API Gateway')->sole();

        $this->assertSame(['X-Custom-Token' => 'secret-token'], $monitor->headers);
        $this->assertSame('basic', $monitor->auth_type);
        $this->assertSame('monitor-user', $monitor->auth_username);
        $this->assertSame('secret-pass', $monitor->auth_password);
        $this->assertSame([['status' => 'ok']], $monitor->post_body);
        $this->assertSame(2000, $monitor->max_response_time_ms);
        $this->assertSame('healthy', $monitor->expected_body);
        $this->assertSame('/healthy/', $monitor->expected_body_regex);
        $this->assertEquals(99.9, (float) $monitor->sla_percentage);
    }

    public function test_port_monitor_normalizes_host_and_ignores_keyword_fields(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->post(route('monitors.store'), [
            'project_id' => $project->id,
            'name' => 'Veritabanı Portu',
            'type' => 'port',
            'url' => 'https://db.example.com:5432',
            'port' => 5432,
            'method' => 'POST',
            'expected_status_code' => 200,
            'keyword' => 'ignored',
            'interval_seconds' => 60,
            'timeout_seconds' => 5,
            'failure_threshold' => 3,
            'recovery_threshold' => 1,
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $monitor = Monitor::query()->where('name', 'Veritabanı Portu')->sole();

        $this->assertSame('db.example.com', $monitor->url);
        $this->assertSame(5432, $monitor->port);
        $this->assertSame('GET', $monitor->method);
        $this->assertNull($monitor->keyword);
    }

    public function test_monitor_can_be_paused_and_resumed(): void
    {
        $user = User::factory()->create();
        $monitor = Monitor::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->post(route('monitors.toggle', $monitor))
            ->assertRedirect();

        $monitor->refresh();

        $this->assertFalse($monitor->is_active);
        $this->assertNull($monitor->next_check_at);

        $this->actingAs($user)
            ->post(route('monitors.toggle', $monitor))
            ->assertRedirect();

        $monitor->refresh();

        $this->assertTrue($monitor->is_active);
        $this->assertNotNull($monitor->next_check_at);
    }

    public function test_monitor_requires_a_valid_url_and_interval(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->post(route('monitors.store'), [
            'project_id' => $project->id,
            'name' => 'Bozuk Monitör',
            'type' => 'http',
            'url' => 'gecersiz-url',
            'method' => 'GET',
            'expected_status_code' => 200,
            'interval_seconds' => 7,
            'timeout_seconds' => 10,
            'failure_threshold' => 2,
            'recovery_threshold' => 1,
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors(['url', 'interval_seconds']);
        $this->assertDatabaseCount('monitors', 0);
    }
}
