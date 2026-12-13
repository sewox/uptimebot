<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SystemHealthAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_audited(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_monitor_create_is_audited_and_shown_on_settings(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();

        $this->actingAs($admin)->post(route('monitors.store'), [
            'project_id' => $project->id,
            'name' => 'Audit Monitor',
            'type' => 'http',
            'url' => 'https://example.com/health',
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
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'monitor.created',
            'description' => 'Audit Monitor',
        ]);

        $this->actingAs($admin)->get(route('settings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Index')
                ->where('health.database.ok', true)
                ->where('health.cache.ok', true)
                ->where('auditLogs.0.action', 'monitor.created')
                ->where('auditLogs.0.user_name', $admin->name)
            );
    }

    public function test_dispatch_command_records_scheduler_timestamp(): void
    {
        Queue::fake();

        Artisan::call('monitors:dispatch');

        $this->assertNotNull(Cache::get('scheduler:last-dispatch-at'));
    }

    public function test_prune_removes_old_audit_logs(): void
    {
        AuditLog::factory()->create(['created_at' => now()->subDays(400)]);
        $recent = AuditLog::factory()->create(['created_at' => now()->subDay()]);

        Artisan::call('checks:prune');

        $this->assertDatabaseMissing('audit_logs', ['created_at' => now()->subDays(400)->toDateTimeString()]);
        $this->assertDatabaseHas('audit_logs', ['id' => $recent->id]);
    }
}
