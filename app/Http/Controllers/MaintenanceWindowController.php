<?php

namespace App\Http\Controllers;

use App\Http\Requests\MaintenanceWindowRequest;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceWindowController extends Controller
{
    public function index(Request $request): Response
    {
        $windows = MaintenanceWindow::query()
            ->with(['monitor.project'])
            ->orderByDesc('starts_at')
            ->get();

        return Inertia::render('Maintenance/Index', [
            'windows' => $windows->map(fn (MaintenanceWindow $window): array => $this->payload($window))->values(),
            'stats' => [
                'active' => $windows->filter(fn (MaintenanceWindow $window): bool => $window->isActive())->count(),
                'upcoming' => $windows->filter(fn (MaintenanceWindow $window): bool => $window->isUpcoming())->count(),
                'finished' => $windows->filter(fn (MaintenanceWindow $window): bool => $window->isFinished())->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Maintenance/Create', [
            'monitors' => $this->monitors(),
            'defaultMonitorId' => $request->integer('monitor') ?: null,
            'defaultStartsAt' => now()->addMinutes(15)->format('Y-m-d\TH:i'),
            'defaultEndsAt' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(MaintenanceWindowRequest $request): RedirectResponse
    {
        MaintenanceWindow::create($request->validated());

        return redirect()
            ->route('maintenance-windows.index')
            ->with('success', __('Bakım penceresi planlandı.'));
    }

    public function edit(MaintenanceWindow $maintenanceWindow): Response
    {
        return Inertia::render('Maintenance/Edit', [
            'window' => $this->payload($maintenanceWindow),
            'monitors' => $this->monitors(),
        ]);
    }

    public function update(MaintenanceWindowRequest $request, MaintenanceWindow $maintenanceWindow): RedirectResponse
    {
        $maintenanceWindow->update($request->validated());

        return redirect()
            ->route('maintenance-windows.index')
            ->with('success', __('Bakım penceresi güncellendi.'));
    }

    public function destroy(MaintenanceWindow $maintenanceWindow): RedirectResponse
    {
        $maintenanceWindow->delete();

        return back()->with('success', __('Bakım penceresi silindi.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(MaintenanceWindow $window): array
    {
        return [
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
                'project' => $window->monitor->relationLoaded('project') && $window->monitor->project !== null
                    ? [
                        'id' => $window->monitor->project->id,
                        'name' => $window->monitor->project->name,
                        'color' => $window->monitor->project->color,
                    ]
                    : null,
            ],
        ];
    }

    /**
     * @return Collection<int, array{id: int, name: string, type: string, project: string|null}>
     */
    private function monitors(): Collection
    {
        return Monitor::query()
            ->with('project')
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'project_id'])
            ->map(fn (Monitor $monitor): array => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'type' => $monitor->type->label(),
                'project' => $monitor->project?->name,
            ]);
    }
}
