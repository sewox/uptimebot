<?php

namespace Tests\Feature;

use App\Models\AppVersion;
use App\Models\User;
use App\Support\AppUpdater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AppUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_version_is_shared_with_the_frontend(): void
    {
        AppVersion::factory()->create(['version' => '1.2.3']);
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertInertia(function (AssertableInertia $page): bool {
            $page->where('appVersion', '1.2.3');

            return true;
        });
    }

    public function test_check_updates_runs_the_update_when_a_new_version_is_available(): void
    {
        Http::fake([
            'https://api.github.com/*' => Http::response(['tag_name' => 'v2.0.0']),
        ]);
        AppVersion::factory()->create(['version' => '1.0.0']);

        $this->artisan('app:check-updates')->assertSuccessful();

        $this->assertDatabaseHas('app_versions', ['version' => '2.0.0']);
    }

    public function test_check_updates_skips_the_update_when_the_latest_version_is_current(): void
    {
        Http::fake([
            'https://api.github.com/*' => Http::response(['tag_name' => '1.0.0']),
        ]);
        AppVersion::factory()->create(['version' => '1.0.0']);

        $this->artisan('app:check-updates')->assertSuccessful();

        $this->assertDatabaseHas('app_versions', ['version' => '1.0.0']);
    }

    public function test_rollback_reverts_the_stored_version_to_the_previous_version(): void
    {
        AppVersion::factory()->create(['version' => '2.0.0']);

        Artisan::shouldReceive('call')->once()->with('migrate:rollback', ['--force' => true])->andReturn(0);

        app(AppUpdater::class)->rollback('1.0.0');

        $this->assertDatabaseHas('app_versions', ['version' => '1.0.0']);
    }

    public function test_rollback_is_skipped_when_the_version_is_current_or_newer(): void
    {
        AppVersion::factory()->create(['version' => '2.0.0']);

        app(AppUpdater::class)->rollback('2.0.0');

        $this->assertDatabaseHas('app_versions', ['version' => '2.0.0']);
    }

    public function test_admin_can_check_for_updates_from_the_settings_page(): void
    {
        Http::fake([
            'https://api.github.com/*' => Http::response(['tag_name' => 'v2.0.0']),
        ]);
        AppVersion::factory()->create(['version' => '1.0.0']);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->from(route('settings.index'))
            ->post(route('updates.check'));

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'v2.0.0'));
        $this->assertDatabaseHas('app_versions', ['version' => '1.0.0']);
        $this->assertTrue(Cache::has('app-latest-version'));
        $this->assertTrue(Cache::has('app-latest-checked-at'));
    }

    public function test_admin_can_start_an_update_from_the_settings_page(): void
    {
        Http::fake([
            'https://api.github.com/*' => Http::response(['tag_name' => 'v2.0.0']),
        ]);
        AppVersion::factory()->create(['version' => '1.0.0']);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->from(route('settings.index'))
            ->post(route('updates.apply'));

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('app_versions', ['version' => '2.0.0']);
    }

    public function test_apply_reports_when_the_app_is_already_up_to_date(): void
    {
        Http::fake([
            'https://api.github.com/*' => Http::response(['tag_name' => 'v1.0.0']),
        ]);
        AppVersion::factory()->create(['version' => '1.0.0']);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->from(route('settings.index'))
            ->post(route('updates.apply'));

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'güncel'));
    }

    public function test_non_admin_cannot_manage_updates(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('updates.check'))->assertForbidden();
        $this->actingAs($user)->post(route('updates.apply'))->assertForbidden();
    }

    public function test_admin_can_view_update_settings(): void
    {
        AppVersion::factory()->create(['version' => '1.0.0']);
        Cache::put('app-latest-version', '2.0.0', now()->addDays(7));
        Cache::put('app-latest-checked-at', '2026-12-08T10:00:00+00:00', now()->addDays(7));
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('settings.index'));

        $response->assertInertia(function (AssertableInertia $page): bool {
            $page->component('Settings/Index')
                ->where('update.current_version', '1.0.0')
                ->where('update.code_version', (string) config('app.version'))
                ->where('update.needs_rebuild', false)
                ->where('update.latest_version', '2.0.0')
                ->where('update.available', true)
                ->where('update.last_checked_at', '2026-12-08T10:00:00+00:00');

            return true;
        });
    }

    public function test_settings_flags_needs_rebuild_when_stamped_version_is_ahead_of_code(): void
    {
        config(['app.version' => '1.0.0']);
        AppVersion::factory()->create(['version' => '2.0.0']);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('settings.index'));

        $response->assertInertia(function (AssertableInertia $page): bool {
            $page->component('Settings/Index')
                ->where('update.current_version', '2.0.0')
                ->where('update.code_version', '1.0.0')
                ->where('update.needs_rebuild', true);

            return true;
        });
    }

    public function test_non_admin_cannot_view_update_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('settings.index'))->assertForbidden();
    }

    public function test_status_exposes_runtime_environment_and_deploy_command(): void
    {
        $status = app(AppUpdater::class)->status();

        $this->assertContains($status['environment'], ['kubernetes', 'docker', 'other']);
        $this->assertNotSame('', $status['deploy_command']);
    }

    public function test_configured_deploy_command_wins_over_runtime_default(): void
    {
        config(['uptime.updates.deploy_command' => '~/uptimebot/deploy.sh']);

        $this->assertSame('~/uptimebot/deploy.sh', app(AppUpdater::class)->deployCommand());
    }

    public function test_kubernetes_environment_is_detected_from_service_host(): void
    {
        $_SERVER['KUBERNETES_SERVICE_HOST'] = '10.96.0.1';

        try {
            $updater = app(AppUpdater::class);

            $this->assertSame('kubernetes', $updater->runtimeEnvironment());
            $this->assertStringContainsString('kubectl rollout restart', $updater->deployCommand());
        } finally {
            unset($_SERVER['KUBERNETES_SERVICE_HOST']);
        }
    }
}
