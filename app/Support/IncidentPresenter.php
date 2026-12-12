<?php

namespace App\Support;

use App\Models\Incident;
use App\Models\IncidentUpdate;
use Illuminate\Support\Collection;

class IncidentPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(Incident $incident): array
    {
        /** @var Collection<int, IncidentUpdate> $updates */
        $updates = match (true) {
            $incident->relationLoaded('updates') => $incident->updates,
            $incident->relationLoaded('publicUpdates') => $incident->publicUpdates,
            default => collect(),
        };

        return [
            'id' => $incident->id,
            'status' => $incident->status->value,
            'status_label' => $incident->status->label(),
            'cause' => $incident->cause,
            'message' => $incident->message,
            'started_at' => $incident->started_at?->toIso8601String(),
            'resolved_at' => $incident->resolved_at?->toIso8601String(),
            'duration_seconds' => $incident->duration_seconds,
            'acknowledged_at' => $incident->acknowledged_at?->toIso8601String(),
            'acknowledged_by_name' => $incident->relationLoaded('acknowledgedBy') ? $incident->acknowledgedBy?->name : null,
            'assigned_to' => $incident->assigned_to,
            'assignee_name' => $incident->relationLoaded('assignee') ? $incident->assignee?->name : null,
            'snoozed_until' => $incident->snoozed_until?->toIso8601String(),
            'last_reminded_at' => $incident->last_reminded_at?->toIso8601String(),
            'updates' => $updates
                ->sortBy('created_at')
                ->map(fn (IncidentUpdate $update): array => [
                    'id' => $update->id,
                    'status' => $update->status->value,
                    'status_label' => $update->status->label(),
                    'tone' => $update->status->tone(),
                    'body' => $update->body,
                    'is_public' => $update->is_public,
                    'user_name' => $update->relationLoaded('user') ? $update->user?->name : null,
                    'created_at' => $update->created_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
            'monitor' => $incident->relationLoaded('monitor') && $incident->monitor !== null
                ? [
                    'id' => $incident->monitor->id,
                    'name' => $incident->monitor->name,
                    'display_target' => $incident->monitor->displayTarget(),
                    'status' => $incident->monitor->status->value,
                    'project' => $incident->monitor->relationLoaded('project') && $incident->monitor->project !== null
                        ? [
                            'id' => $incident->monitor->project->id,
                            'name' => $incident->monitor->project->name,
                            'color' => $incident->monitor->project->color,
                        ]
                        : null,
                ]
                : null,
        ];
    }
}
