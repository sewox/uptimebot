<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Support\IncidentPresenter;
use App\Support\MonitorPresenter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PublicStatusPageController extends Controller
{
    public function __invoke(string $slug): Response|RedirectResponse
    {
        $statusPage = StatusPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        if ($statusPage->isPrivate() && ! auth()->check()) {
            return redirect()->guest(route('login'));
        }

        $monitors = $statusPage->monitors()
            ->with([
                'project',
                'activeMaintenance',
                'dailyStats' => fn ($stats) => $stats->where('date', '>=', now()->subDays(89)->toDateString()),
            ])
            ->get();

        $activeMonitors = $monitors->where('is_active', true);
        $maintenanceMonitors = $monitors->filter(
            fn (Monitor $monitor): bool => $monitor->is_active && $monitor->activeMaintenanceWindow() !== null,
        );
        $downMonitors = $activeMonitors->filter(
            fn (Monitor $monitor): bool => $monitor->isDown() && $monitor->activeMaintenanceWindow() === null,
        );

        $overallStatus = match (true) {
            $monitors->isEmpty() => 'empty',
            $downMonitors->isNotEmpty() => 'down',
            $maintenanceMonitors->isNotEmpty() => 'maintenance',
            default => 'operational',
        };

        $monitorPayloads = $monitors->map(function (Monitor $monitor): array {
            $series = MonitorPresenter::series($monitor, 90);

            return [
                ...MonitorPresenter::payload($monitor, 90),
                'uptime_7d' => MonitorPresenter::uptimeFromSeries($series, 7),
                'uptime_90d' => MonitorPresenter::uptimeFromSeries($series, 90),
            ];
        })->values();

        $incidents = Incident::query()
            ->with(['monitor.project', 'publicUpdates'])
            ->whereIn('monitor_id', $monitors->pluck('id'))
            ->where(function ($query): void {
                $query->whereNull('resolved_at')
                    ->orWhere('started_at', '>=', now()->subDays(14));
            })
            ->latest('started_at')
            ->limit(30)
            ->get();

        $maintenanceWindows = MaintenanceWindow::query()
            ->with('monitor')
            ->whereIn('monitor_id', $monitors->pluck('id'))
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(10)
            ->get();

        return Inertia::render('Status/Show', [
            'statusPage' => [
                'id' => $statusPage->id,
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'headline' => $statusPage->headline,
                'description' => $statusPage->description,
                'accent_color' => $statusPage->accent_color,
                'visibility' => $statusPage->visibility->value,
                'logo_url' => $statusPage->logo_url,
                'support_url' => $statusPage->support_url,
                'announcement' => $statusPage->announcement,
                'footer_text' => $statusPage->footer_text,
                'show_uptime_bars' => $statusPage->show_uptime_bars,
                'show_incident_history' => $statusPage->show_incident_history,
                'show_maintenance' => $statusPage->show_maintenance,
                'show_subscribe_form' => $statusPage->show_subscribe_form,
                'show_powered_by' => $statusPage->show_powered_by,
                'custom_css' => $statusPage->custom_css,
                'can_subscribe' => $statusPage->isPublic() && $statusPage->show_subscribe_form,
                'subscribers_count' => $statusPage->subscribers()->active()->count(),
            ],
            'monitors' => $monitorPayloads,
            'incidents' => $incidents->map(fn (Incident $incident): array => IncidentPresenter::payload($incident))->values(),
            'maintenanceWindows' => $maintenanceWindows->map(fn (MaintenanceWindow $window): array => [
                'id' => $window->id,
                'title' => $window->title,
                'description' => $window->description,
                'starts_at' => $window->starts_at?->toIso8601String(),
                'ends_at' => $window->ends_at?->toIso8601String(),
                'status' => $window->status(),
                'status_label' => $window->statusLabel(),
                'monitor' => [
                    'id' => $window->monitor->id,
                    'name' => $window->monitor->name,
                ],
            ])->values(),
            'overallStatus' => $overallStatus,
            'updatedAt' => now()->toIso8601String(),
        ]);
    }
}
