<?php

namespace Tests\Feature;

use App\Models\AppVersion;
use App\Models\User;
use App\Support\AppUpdater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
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
}
