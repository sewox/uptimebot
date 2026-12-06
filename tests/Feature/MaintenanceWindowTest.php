<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\User;
use App\Monitoring\CheckResult;
use App\Monitoring\ProcessCheckResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaintenanceWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_schedule_a_maintenance_window(): void
    {
        $user = User::factory()->create();
        $monitor = Monitor::factory()->create();

        $response = $this->actingAs($user)->post(route('maintenance-windows.store'), [
            'monitor_id' => $monitor->id,
            'title' => 'Veritabanı yükseltmesi',
            'description' => 'PostgreSQL 17 sürümüne geçilecek.',
            'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addHours(2)->format('Y-m-d H:i:s'),
        ]);

        $response->assertRedirect(route('maintenance-windows.index'));
        $this->assertDatabaseHas('maintenance_windows', [
            'monitor_id' => $monitor->id,
            'title' => 'Veritabanı yükseltmesi',
        ]);
    }

    public function test_active_maintenance_suppresses_incidents_and_resumes_afterward(): void
    {
        $monitor = Monitor::factory()->create([
            'status' => MonitorStatus::Pending,
            'failure_threshold' => 1,
        ]);

        $window = MaintenanceWindow::query()->create([
            'monitor_id' => $monitor->id,
            'title' => 'Planlı bakım',
            'description' => null,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);

        $processor = app(ProcessCheckResult::class);
        $processor->handle($monitor, $this->downResult());

        $monitor->refresh();

        $this->assertSame(MonitorStatus::Pending, $monitor->status);
        $this->assertSame(1, $monitor->consecutive_failures);
        $this->assertDatabaseCount('incidents', 0);

        $window->update([
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
        ]);

        $processor->handle($monitor, $this->downResult());

        $monitor->refresh();

        $this->assertSame(MonitorStatus::Down, $monitor->status);
        $this->assertDatabaseCount('incidents', 1);
    }

    public function test_public_status_page_reports_maintenance_instead_of_down(): void
    {
        $statusPage = StatusPage::factory()->create(['is_published' => true]);
        $monitor = Monitor::factory()->down()->create();

        $statusPage->monitors()->attach($monitor, ['display_order' => 0]);

        MaintenanceWindow::query()->create([
            'monitor_id' => $monitor->id,
            'title' => 'Ağ bakımı',
            'description' => null,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);

        $this->get(route('status.show', $statusPage->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('overallStatus', 'maintenance')
                ->where('monitors.0.in_maintenance', true)
                ->where('monitors.0.maintenance.title', 'Ağ bakımı')
            );
    }

    private function downResult(): CheckResult
    {
        return CheckResult::down(
            cause: 'connection',
            errorMessage: 'Connection timed out.',
            responseTimeMs: 30000,
        );
    }
}
