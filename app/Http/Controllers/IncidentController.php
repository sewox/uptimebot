<?php

namespace App\Http\Controllers;

use App\Enums\IncidentStatus;
use App\Enums\IncidentUpdateStatus;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\IncidentPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class IncidentController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Incident::query()
            ->with(['monitor.project', 'assignee', 'acknowledgedBy'])
            ->latest('started_at');

        $status = $request->string('status')->toString();

        if ($status === IncidentStatus::Open->value) {
            $query->open();
        } elseif ($status === IncidentStatus::Resolved->value) {
            $query->whereNotNull('resolved_at');
        }

        if ($request->filled('monitor')) {
            $query->where('monitor_id', $request->integer('monitor'));
        }

        $incidents = $query->paginate(30)->withQueryString()->through(
            fn (Incident $incident): array => IncidentPresenter::payload($incident),
        );

        $stats = Incident::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN resolved_at IS NULL THEN 1 ELSE 0 END) as open_count')
            ->selectRaw('AVG(CASE WHEN resolved_at IS NOT NULL THEN duration_seconds END) as avg_duration')
            ->selectRaw('SUM(CASE WHEN resolved_at IS NOT NULL THEN duration_seconds ELSE 0 END) as total_downtime')
            ->first();

        return Inertia::render('Incidents/Index', [
            'incidents' => $incidents,
            'monitors' => Monitor::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['status', 'monitor']),
            'stats' => [
                'total' => (int) ($stats->total ?? 0),
                'open' => (int) ($stats->open_count ?? 0),
                'avg_duration_seconds' => $stats?->avg_duration !== null ? (int) round((float) $stats->avg_duration) : null,
                'total_downtime_seconds' => (int) ($stats->total_downtime ?? 0),
            ],
        ]);
    }

    public function show(Incident $incident): Response
    {
        $incident->load(['monitor.project', 'updates.user', 'assignee', 'acknowledgedBy']);

        return Inertia::render('Incidents/Show', [
            'incident' => IncidentPresenter::payload($incident),
            'team' => User::query()->orderBy('name')->get(['id', 'name']),
            'statusOptions' => collect(IncidentUpdateStatus::cases())
                ->map(fn (IncidentUpdateStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function acknowledge(Request $request, Incident $incident): RedirectResponse
    {
        $validated = $request->validate([
            'snooze_minutes' => ['nullable', 'integer', Rule::in([0, 15, 60, 240])],
        ]);

        $snoozeMinutes = (int) ($validated['snooze_minutes'] ?? 0);

        $incident->acknowledge(
            $request->user(),
            $snoozeMinutes > 0 ? now()->addMinutes($snoozeMinutes) : null,
        );

        AuditLogger::record('incident.acknowledged', $incident, $incident->monitor?->name);

        return back()->with('success', __('Kesinti onaylandı.'));
    }

    public function assign(Request $request, Incident $incident): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        $incident->forceFill(['assigned_to' => $validated['user_id'] ?? null])->save();

        AuditLogger::record('incident.assigned', $incident, $incident->assignee?->name);

        return back()->with('success', __('Kesinti atandı.'));
    }
}
