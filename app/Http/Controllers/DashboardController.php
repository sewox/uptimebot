<?php

namespace App\Http\Controllers;

use App\Enums\MonitorStatus;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use App\Support\AppUpdater;
use App\Support\IncidentPresenter;
use App\Support\MonitorPresenter;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $monitors = Monitor::query()
            ->with([
                'project',
                'activeMaintenance',
                'dailyStats' => fn ($query) => $query->where('date', '>=', now()->subDays(29)->toDateString()),
            ])
            ->orderBy('name')
            ->get();

        $checkStats = Check::query()
            ->where('checked_at', '>=', now()->subDay())
            ->selectRaw('COUNT(*) as total_checks, AVG(response_time_ms) as avg_response_time')
            ->first();

        $incidentStats = Incident::query()
            ->where('started_at', '>=', now()->subDays(30))
            ->selectRaw('COUNT(*) as total, AVG(duration_seconds) as avg_duration')
            ->first();

        $openIncidents = Incident::query()
            ->with(['monitor.project'])
            ->open()
            ->latest('started_at')
            ->limit(5)
            ->get();

        $recentIncidents = Incident::query()
            ->with(['monitor.project'])
            ->latest('started_at')
            ->limit(8)
            ->get();

        $updater = app(AppUpdater::class);
        $currentVersion = $updater->currentVersion();
        $latestVersion = $updater->rememberedLatestVersion();

        return Inertia::render('Dashboard', [
            'monitors' => $monitors->map(fn (Monitor $monitor): array => MonitorPresenter::payload($monitor, 30))->values(),
            'stats' => [
                'total' => $monitors->count(),
                'up' => $monitors->filter(fn (Monitor $monitor): bool => $monitor->is_active && $monitor->status === MonitorStatus::Up)->count(),
                'down' => $monitors->filter(fn (Monitor $monitor): bool => $monitor->is_active && $monitor->status === MonitorStatus::Down && $monitor->activeMaintenanceWindow() === null)->count(),
                'pending' => $monitors->filter(fn (Monitor $monitor): bool => $monitor->is_active && $monitor->status === MonitorStatus::Pending)->count(),
                'maintenance' => $monitors->filter(fn (Monitor $monitor): bool => $monitor->is_active && $monitor->activeMaintenanceWindow() !== null)->count(),
                'paused' => $monitors->where('is_active', false)->count(),
                'checks_24h' => (int) ($checkStats->total_checks ?? 0),
                'avg_response_time_ms' => $checkStats?->avg_response_time !== null
                    ? (int) round((float) $checkStats->avg_response_time)
                    : null,
                'incidents_30d' => (int) ($incidentStats->total ?? 0),
                'avg_incident_duration_seconds' => $incidentStats?->avg_duration !== null
                    ? (int) round((float) $incidentStats->avg_duration)
                    : null,
            ],
            'openIncidents' => $openIncidents->map(fn (Incident $incident): array => IncidentPresenter::payload($incident))->values(),
            'recentIncidents' => $recentIncidents->map(fn (Incident $incident): array => IncidentPresenter::payload($incident))->values(),
            'update' => [
                'current_version' => $currentVersion,
                'latest_version' => $latestVersion,
                'available' => $latestVersion !== null && version_compare($latestVersion, $currentVersion, '>'),
            ],
            'serverTime' => now()->toIso8601String(),
        ]);
    }
}
