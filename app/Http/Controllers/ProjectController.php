<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Support\MonitorPresenter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(): Response
    {
        $projects = Project::query()
            ->with(['monitors' => fn ($query) => $query->with('activeMaintenance')->orderBy('name')])
            ->withCount('monitors')
            ->orderBy('name')
            ->get();

        return Inertia::render('Projects/Index', [
            'projects' => $projects->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'slug' => $project->slug,
                'description' => $project->description,
                'color' => $project->color,
                'monitors_count' => $project->monitors_count,
                'down_count' => $project->monitors->filter(fn ($monitor) => $monitor->isDown() && $monitor->activeMaintenanceWindow() === null)->count(),
                'paused_count' => $project->monitors->filter(fn ($monitor) => ! $monitor->is_active)->count(),
                'uptime_30d' => $this->projectUptime($project),
            ])->values(),
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        Project::create($request->validated());

        return back()->with('success', __('Proje oluşturuldu.'));
    }

    public function show(Project $project): Response
    {
        $project->load([
            'monitors' => fn ($query) => $query->with([
                'project',
                'activeMaintenance',
                'dailyStats' => fn ($stats) => $stats->where('date', '>=', now()->subDays(29)->toDateString()),
            ])->orderBy('name'),
        ]);

        return Inertia::render('Projects/Show', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'slug' => $project->slug,
                'description' => $project->description,
                'color' => $project->color,
                'uptime_30d' => $this->projectUptime($project),
            ],
            'monitors' => $project->monitors
                ->map(fn ($monitor): array => MonitorPresenter::payload($monitor, 30))
                ->values(),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        return back()->with('success', __('Proje güncellendi.'));
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();

        return redirect()->route('projects.index')->with('success', __('Proje ve bağlı monitörler silindi.'));
    }

    private function projectUptime(Project $project): ?float
    {
        $total = 0;
        $successful = 0;

        foreach ($project->monitors as $monitor) {
            $stats = $monitor->relationLoaded('dailyStats')
                ? $monitor->dailyStats
                : $monitor->dailyStats()->where('date', '>=', now()->subDays(29)->toDateString())->get();

            $total += (int) $stats->sum('total_checks');
            $successful += (int) $stats->sum('successful_checks');
        }

        return $total === 0 ? null : round($successful / $total * 100, 2);
    }
}
