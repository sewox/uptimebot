<?php

namespace Tests\Feature;

use App\Enums\StatusPageVisibility;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicStatusPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_status_page_lists_attached_monitors(): void
    {
        $statusPage = StatusPage::factory()->create([
            'name' => 'Acme Durum',
            'slug' => 'acme',
            'is_published' => true,
        ]);

        $monitor = Monitor::factory()->up()->create(['name' => 'Acme API']);
        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        $response = $this->get(route('status.show', 'acme'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Status/Show')
            ->where('statusPage.slug', 'acme')
            ->where('statusPage.name', 'Acme Durum')
            ->where('overallStatus', 'operational')
            ->has('monitors', 1)
            ->where('monitors.0.name', 'Acme API')
            ->has('updatedAt')
        );
    }

    public function test_status_page_reports_down_when_an_active_monitor_is_down(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $monitor = Monitor::factory()->down()->create();
        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'started_at' => now()->subHour(),
        ]);

        $response = $this->get(route('status.show', $statusPage->slug));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('overallStatus', 'down')
            ->has('incidents', 1)
            ->where('incidents.0.monitor.name', $monitor->name)
        );
    }

    public function test_paused_down_monitor_does_not_mark_page_as_down(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $monitor = Monitor::factory()->down()->paused()->create();
        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        $response = $this->get(route('status.show', $statusPage->slug));

        $response->assertInertia(fn (Assert $page) => $page
            ->where('overallStatus', 'operational')
        );
    }

    public function test_unpublished_status_page_is_not_accessible(): void
    {
        StatusPage::factory()->create([
            'slug' => 'gizli',
            'is_published' => false,
        ]);

        $this->get(route('status.show', 'gizli'))->assertNotFound();
    }

    public function test_empty_status_page_reports_empty_state(): void
    {
        StatusPage::factory()->create([
            'slug' => 'bos',
            'is_published' => true,
        ]);

        $this->get(route('status.show', 'bos'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('overallStatus', 'empty')
                ->has('monitors', 0)
            );
    }

    public function test_private_status_page_redirects_guests_to_login(): void
    {
        StatusPage::factory()->create([
            'slug' => 'ekip',
            'is_published' => true,
            'visibility' => StatusPageVisibility::Private,
        ]);

        $this->get(route('status.show', 'ekip'))
            ->assertRedirect(route('login'));
    }

    public function test_private_status_page_is_visible_to_signed_in_users(): void
    {
        StatusPage::factory()->create([
            'slug' => 'ekip',
            'is_published' => true,
            'visibility' => StatusPageVisibility::Private,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('status.show', 'ekip'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Status/Show')
                ->where('statusPage.visibility', 'private')
                ->where('statusPage.can_subscribe', false)
            );
    }

    public function test_unpublished_private_status_page_stays_hidden_from_signed_in_users(): void
    {
        StatusPage::factory()->create([
            'slug' => 'taslak',
            'is_published' => false,
            'visibility' => StatusPageVisibility::Private,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('status.show', 'taslak'))
            ->assertNotFound();
    }

    public function test_subscribing_to_a_private_status_page_is_not_allowed(): void
    {
        StatusPage::factory()->create([
            'slug' => 'ekip',
            'is_published' => true,
            'visibility' => StatusPageVisibility::Private,
        ]);

        $this->post(route('status.subscribe', 'ekip'), ['email' => 'a@example.com'])
            ->assertNotFound();
    }

    public function test_public_status_page_exposes_customization_payload(): void
    {
        StatusPage::factory()->create([
            'slug' => 'acme',
            'is_published' => true,
            'visibility' => StatusPageVisibility::Public,
            'logo_url' => 'https://example.com/logo.png',
            'announcement' => 'Planlı bakım duyurusu',
        ]);

        $this->get(route('status.show', 'acme'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('statusPage.visibility', 'public')
                ->where('statusPage.logo_url', 'https://example.com/logo.png')
                ->where('statusPage.announcement', 'Planlı bakım duyurusu')
                ->where('statusPage.show_uptime_bars', true)
                ->where('statusPage.can_subscribe', true)
            );
    }

    public function test_admin_can_update_status_page_customization(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('status-pages.update', $statusPage), [
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'accent_color' => '#0ea5e9',
                'is_published' => true,
                'visibility' => 'private',
                'logo_url' => 'https://example.com/logo.png',
                'support_url' => 'https://example.com/support',
                'announcement' => 'Duyuru metni',
                'footer_text' => 'Altbilgi',
                'show_uptime_bars' => false,
                'show_incident_history' => true,
                'show_maintenance' => false,
                'show_subscribe_form' => true,
                'show_powered_by' => false,
                'custom_css' => '.card { border-radius: 4px; }',
                'monitors' => [],
            ])
            ->assertRedirect(route('status-pages.index'));

        $this->assertDatabaseHas('status_pages', [
            'id' => $statusPage->id,
            'visibility' => 'private',
            'logo_url' => 'https://example.com/logo.png',
            'support_url' => 'https://example.com/support',
            'announcement' => 'Duyuru metni',
            'footer_text' => 'Altbilgi',
            'show_uptime_bars' => false,
            'show_maintenance' => false,
            'show_powered_by' => false,
            'custom_css' => '.card { border-radius: 4px; }',
        ]);
    }

    public function test_admin_can_upload_status_page_logo(): void
    {
        Storage::fake('public');

        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('status-pages.update', $statusPage), [
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'accent_color' => '#0ea5e9',
                'is_published' => true,
                'logo_url' => 'https://example.com/typed.png',
                'logo_file' => UploadedFile::fake()->image('logo.png'),
                'monitors' => [],
            ])
            ->assertRedirect(route('status-pages.index'));

        $statusPage->refresh();

        $this->assertStringContainsString('/storage/status-logos/', (string) $statusPage->logo_url);
        Storage::disk('public')->assertExists(
            substr((string) $statusPage->logo_url, strpos((string) $statusPage->logo_url, '/storage/') + strlen('/storage/')),
        );
    }

    public function test_replacing_status_page_logo_removes_the_old_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('status-logos/old.png', 'old');

        $statusPage = StatusPage::factory()->create([
            'is_published' => true,
            'logo_url' => asset('storage/status-logos/old.png'),
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('status-pages.update', $statusPage), [
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'accent_color' => '#0ea5e9',
                'is_published' => true,
                'logo_file' => UploadedFile::fake()->image('new.png'),
                'monitors' => [],
            ])
            ->assertRedirect(route('status-pages.index'));

        Storage::disk('public')->assertMissing('status-logos/old.png');
    }

    public function test_admin_can_remove_status_page_logo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('status-logos/old.png', 'old');

        $statusPage = StatusPage::factory()->create([
            'is_published' => true,
            'logo_url' => asset('storage/status-logos/old.png'),
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('status-pages.update', $statusPage), [
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'accent_color' => '#0ea5e9',
                'is_published' => true,
                'logo_remove' => true,
                'monitors' => [],
            ])
            ->assertRedirect(route('status-pages.index'));

        $this->assertNull($statusPage->refresh()->logo_url);
        Storage::disk('public')->assertMissing('status-logos/old.png');
    }

    public function test_logo_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('status-pages.update', $statusPage), [
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'accent_color' => '#0ea5e9',
                'is_published' => true,
                'logo_file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
                'monitors' => [],
            ])
            ->assertSessionHasErrors('logo_file');
    }

    public function test_password_protected_page_unlock_flow(): void
    {
        StatusPage::factory()->create([
            'slug' => 'kilitli',
            'is_published' => true,
            'visibility' => StatusPageVisibility::Password,
            'password_hash' => Hash::make('secret1'),
        ]);

        $this->get(route('status.show', 'kilitli'))
            ->assertRedirect(route('status.unlock', 'kilitli'));

        $this->get(route('status.unlock', 'kilitli'))->assertOk();

        $this->post(route('status.unlock.store', 'kilitli'), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $this->post(route('status.unlock.store', 'kilitli'), ['password' => 'secret1'])
            ->assertRedirect(route('status.show', 'kilitli'));

        $this->get(route('status.show', 'kilitli'))->assertOk();
    }

    public function test_password_protected_page_is_visible_to_signed_in_users_without_unlock(): void
    {
        StatusPage::factory()->create([
            'slug' => 'kilitli',
            'is_published' => true,
            'visibility' => StatusPageVisibility::Password,
            'password_hash' => Hash::make('secret1'),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('status.show', 'kilitli'))
            ->assertOk();
    }

    public function test_component_override_down_marks_page_down(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $monitor = Monitor::factory()->up()->create();
        $statusPage->monitors()->attach($monitor, [
            'display_order' => 0,
            'override_status' => 'down',
            'override_message' => 'El ile bakıma alındı',
        ]);

        $this->get(route('status.show', $statusPage->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('overallStatus', 'down')
                ->where('monitors.0.component_override_status', 'down')
                ->where('monitors.0.component_override_message', 'El ile bakıma alındı')
            );
    }

    public function test_component_override_degraded_marks_page_degraded(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $monitor = Monitor::factory()->up()->create();
        $statusPage->monitors()->attach($monitor, [
            'display_order' => 0,
            'override_status' => 'degraded',
        ]);

        $this->get(route('status.show', $statusPage->slug))
            ->assertInertia(fn (Assert $page) => $page
                ->where('overallStatus', 'degraded')
            );
    }

    public function test_status_badge_renders_svg_for_public_page(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true, 'name' => 'Acme']);
        $monitor = Monitor::factory()->up()->create();
        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        $this->get(route('status.badge', $statusPage->slug))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('Acme')
            ->assertSee('Operasyonel');
    }

    public function test_status_badge_is_hidden_for_private_pages(): void
    {
        $statusPage = StatusPage::factory()->create([
            'is_published' => true,
            'visibility' => StatusPageVisibility::Private,
        ]);

        $this->get(route('status.badge', $statusPage->slug))->assertNotFound();
    }

    public function test_monitor_badge_reflects_component_override(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $monitor = Monitor::factory()->up()->create(['name' => 'Api']);
        $statusPage->monitors()->attach($monitor, [
            'display_order' => 0,
            'override_status' => 'maintenance',
        ]);

        $this->get(route('status.badge.monitor', [$statusPage->slug, $monitor->id]))
            ->assertOk()
            ->assertSee('Api')
            ->assertSee('Bakımda');
    }

    public function test_custom_css_cannot_break_out_of_style_tag(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('status-pages.update', $statusPage), [
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'accent_color' => '#0ea5e9',
                'is_published' => true,
                'custom_css' => '</style><script>alert(1)</script>',
                'monitors' => [],
            ])
            ->assertSessionHasErrors('custom_css');
    }
}
