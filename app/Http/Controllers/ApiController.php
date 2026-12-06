<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function monitors(): JsonResponse
    {
        $monitors = Monitor::query()->with('project')->latest()->get();

        return response()->json([
            'data' => $monitors->map(function (Monitor $monitor): array {
                return [
                    'id' => $monitor->id,
                    'name' => $monitor->name,
                    'type' => $monitor->type->value,
                    'url' => $monitor->url,
                    'status' => $monitor->status->value,
                    'last_checked_at' => $monitor->last_checked_at?->toIso8601String(),
                    'next_check_at' => $monitor->next_check_at?->toIso8601String(),
                    'last_response_time_ms' => $monitor->last_response_time_ms,
                    'last_error' => $monitor->last_error,
                    'project' => $monitor->project === null
                        ? null
                        : [
                            'id' => $monitor->project->id,
                            'name' => $monitor->project->name,
                            'color' => $monitor->project->color,
                        ],
                ];
            })->values(),
        ]);
    }

    public function monitor(int $monitor): JsonResponse
    {
        $monitorModel = Monitor::query()->with('project')->findOrFail($monitor);

        return response()->json([
            'data' => [
                'id' => $monitorModel->id,
                'name' => $monitorModel->name,
                'type' => $monitorModel->type->value,
                'url' => $monitorModel->url,
                'status' => $monitorModel->status->value,
                'last_checked_at' => $monitorModel->last_checked_at?->toIso8601String(),
                'next_check_at' => $monitorModel->next_check_at?->toIso8601String(),
                'last_response_time_ms' => $monitorModel->last_response_time_ms,
                'last_error' => $monitorModel->last_error,
                'project' => $monitorModel->project === null
                    ? null
                    : [
                        'id' => $monitorModel->project->id,
                        'name' => $monitorModel->project->name,
                        'color' => $monitorModel->project->color,
                    ],
            ],
        ]);
    }

    public function incidents(Request $request): JsonResponse
    {
        $query = Incident::query()->with('monitor')->latest('started_at');

        if ($monitorId = $request->query('monitor_id')) {
            $query->where('monitor_id', $monitorId);
        }

        $incidents = $query->limit(100)->get();

        return response()->json([
            'data' => $incidents->map(function (Incident $incident): array {
                return [
                    'id' => $incident->id,
                    'status' => $incident->status->value,
                    'monitor_id' => $incident->monitor_id,
                    'started_at' => $incident->started_at?->toIso8601String(),
                    'resolved_at' => $incident->resolved_at?->toIso8601String(),
                    'duration_seconds' => $incident->duration_seconds,
                    'message' => $incident->message,
                    'cause' => $incident->cause,
                ];
            })->values(),
        ]);
    }
}
