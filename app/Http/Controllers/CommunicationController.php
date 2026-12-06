<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\NotificationChannel;
use App\Models\StatusPage;
use App\Models\StatusPageSubscriber;
use App\Support\IncidentPresenter;
use Inertia\Inertia;
use Inertia\Response;

class CommunicationController extends Controller
{
    public function __invoke(): Response
    {
        $openIncidents = Incident::query()
            ->with(['monitor.project', 'updates.user'])
            ->open()
            ->latest('started_at')
            ->limit(6)
            ->get();

        $recentIncidents = Incident::query()
            ->with(['monitor.project', 'updates.user'])
            ->latest('started_at')
            ->limit(6)
            ->get();

        $statusPages = StatusPage::query()
            ->withCount(['monitors', 'subscribers'])
            ->orderBy('name')
            ->get()
            ->map(fn (StatusPage $page): array => [
                'id' => $page->id,
                'name' => $page->name,
                'slug' => $page->slug,
                'headline' => $page->headline,
                'accent_color' => $page->accent_color,
                'is_published' => $page->is_published,
                'monitors_count' => $page->monitors_count,
                'subscribers_count' => $page->subscribers_count,
                'public_url' => route('status.show', $page->slug),
            ]);

        $notificationChannels = NotificationChannel::query()
            ->withCount('monitors')
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (NotificationChannel $channel): array => [
                'id' => $channel->id,
                'name' => $channel->name,
                'type' => $channel->type->value,
                'type_label' => $channel->type->label(),
                'summary' => $channel->summary(),
                'is_active' => $channel->is_active,
                'monitors_count' => $channel->monitors_count,
            ]);

        $maintenanceWindows = MaintenanceWindow::query()
            ->where('ends_at', '>=', now())
            ->with('monitor')
            ->orderBy('starts_at')
            ->limit(8)
            ->get()
            ->map(fn (MaintenanceWindow $window): array => [
                'id' => $window->id,
                'title' => $window->title,
                'description' => $window->description,
                'starts_at' => $window->starts_at?->toIso8601String(),
                'ends_at' => $window->ends_at?->toIso8601String(),
                'status' => $window->status(),
                'status_label' => $window->statusLabel(),
                'monitor' => [
                    'id' => $window->monitor?->id,
                    'name' => $window->monitor?->name,
                ],
            ]);

        return Inertia::render('Communication/Index', [
            'stats' => [
                'open_incidents' => Incident::query()->open()->count(),
                'active_subscribers' => StatusPageSubscriber::query()->active()->count(),
                'active_channels' => NotificationChannel::query()->where('is_active', true)->count(),
                'maintenance_active' => MaintenanceWindow::query()->active()->count(),
            ],
            'incidents' => Incident::query()
                ->with(['monitor.project', 'updates.user'])
                ->latest('started_at')
                ->limit(8)
                ->get()
                ->map(fn (Incident $incident): array => IncidentPresenter::payload($incident))
                ->values(),
            'openIncidents' => $openIncidents->map(fn (Incident $incident): array => IncidentPresenter::payload($incident))->values(),
            'statusPages' => $statusPages,
            'notificationChannels' => $notificationChannels,
            'maintenanceWindows' => $maintenanceWindows,
            'serverTime' => now()->toIso8601String(),
        ]);
    }
}
