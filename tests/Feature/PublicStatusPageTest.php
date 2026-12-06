<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
