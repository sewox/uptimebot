<?php

namespace App\Http\Controllers;

use App\Enums\MonitorType;
use App\Http\Requests\MonitorRequest;
use App\Jobs\RunMonitorCheck;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\Project;
use App\Support\MonitorWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

    public function storeMonitor(MonitorRequest $request, MonitorWriter $writer): JsonResponse
    {
        $monitor = $writer->create($request->validated());
        $monitor->refresh();
        $monitor->load(['project', 'tags']);

        return response()->json(['data' => $this->monitorPayload($monitor)], 201);
    }

    public function updateMonitor(MonitorRequest $request, int $monitor, MonitorWriter $writer): JsonResponse
    {
        $monitorModel = Monitor::query()->findOrFail($monitor);
        $writer->update($monitorModel, $request->validated());
        $monitorModel->load(['project', 'tags']);

        return response()->json(['data' => $this->monitorPayload($monitorModel)]);
    }

    public function destroyMonitor(int $monitor): JsonResponse
    {
        Monitor::query()->findOrFail($monitor)->delete();

        return response()->json(['message' => 'Monitor deleted.']);
    }

    public function checkMonitor(int $monitor): JsonResponse
    {
        $monitorModel = Monitor::query()->findOrFail($monitor);

        if ($monitorModel->type === MonitorType::Heartbeat) {
            return response()->json(['message' => __('Heartbeat monitörleri ping bekler; manuel kontrol yapılamaz.')], 422);
        }

        RunMonitorCheck::dispatch($monitorModel);

        return response()->json(['message' => 'Check queued.'], 202);
    }

    public function exportMonitors(): JsonResponse
    {
        $monitors = Monitor::query()
            ->with(['project', 'tags', 'notificationChannels'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $monitors->map(fn (Monitor $monitor): array => $this->exportRow($monitor))->values(),
        ]);
    }

    public function importMonitors(Request $request, MonitorWriter $writer): JsonResponse
    {
        $validated = $request->validate([
            'monitors' => ['required', 'array', 'min:1', 'max:200'],
        ]);

        $created = 0;
        $failed = [];

        foreach ($validated['monitors'] as $index => $item) {
            if (! is_array($item)) {
                $failed[] = ['index' => $index, 'errors' => ['monitor' => ['Invalid monitor definition.']]];

                continue;
            }

            try {
                $writer->create($this->validatedImportItem($item));
                $created++;
            } catch (ValidationException $exception) {
                $failed[] = ['index' => $index, 'errors' => $exception->errors()];
            }
        }

        return response()->json(['created' => $created, 'failed' => $failed], 201);
    }

    public function projects(): JsonResponse
    {
        $projects = Project::query()->withCount('monitors')->orderBy('name')->get();

        return response()->json([
            'data' => $projects->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'slug' => $project->slug,
                'description' => $project->description,
                'color' => $project->color,
                'monitors_count' => $project->monitors_count,
            ])->values(),
        ]);
    }

    public function storeProject(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $project = Project::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? '#6366f1',
        ]);

        return response()->json([
            'data' => [
                'id' => $project->id,
                'name' => $project->name,
                'slug' => $project->slug,
                'color' => $project->color,
            ],
        ], 201);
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

    /**
     * @return array<string, mixed>
     */
    private function monitorPayload(Monitor $monitor): array
    {
        return [
            'id' => $monitor->id,
            'name' => $monitor->name,
            'type' => $monitor->type->value,
            'url' => $monitor->url,
            'status' => $monitor->status->value,
            'is_active' => $monitor->is_active,
            'project' => $monitor->project === null
                ? null
                : [
                    'id' => $monitor->project->id,
                    'name' => $monitor->project->name,
                    'color' => $monitor->project->color,
                ],
            'tags' => $monitor->tags->map(fn ($tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function exportRow(Monitor $monitor): array
    {
        return [
            'name' => $monitor->name,
            'type' => $monitor->type->value,
            'url' => $monitor->url,
            'method' => $monitor->method,
            'expected_status_code' => $monitor->expected_status_code,
            'keyword' => $monitor->keyword,
            'keyword_case_sensitive' => $monitor->keyword_case_sensitive,
            'port' => $monitor->port,
            'interval_seconds' => $monitor->interval_seconds,
            'timeout_seconds' => $monitor->timeout_seconds,
            'failure_threshold' => $monitor->failure_threshold,
            'recovery_threshold' => $monitor->recovery_threshold,
            'is_active' => $monitor->is_active,
            'verify_ssl' => $monitor->verify_ssl,
            'follow_redirects' => $monitor->follow_redirects,
            'ssl_expiry_threshold_days' => $monitor->ssl_expiry_threshold_days,
            'heartbeat_grace_seconds' => $monitor->heartbeat_grace_seconds,
            'headers' => $monitor->headers,
            'auth_type' => $monitor->auth_type,
            'auth_username' => $monitor->auth_username,
            'post_body' => $monitor->post_body,
            'max_response_time_ms' => $monitor->max_response_time_ms,
            'expected_body' => $monitor->expected_body,
            'expected_body_regex' => $monitor->expected_body_regex,
            'sla_percentage' => $monitor->sla_percentage !== null ? (float) $monitor->sla_percentage : null,
            'dns_record_type' => $monitor->dns_record_type,
            'expected_dns_value' => $monitor->expected_dns_value,
            'domain_expiry_threshold_days' => $monitor->domain_expiry_threshold_days,
            'expected_response_headers' => $monitor->expected_response_headers,
            'json_path' => $monitor->json_path,
            'json_expected' => $monitor->json_expected,
            'project' => $monitor->project?->name,
            'notification_channel_names' => $monitor->notificationChannels->pluck('name')->values(),
            'tags' => $monitor->tags->pluck('name')->values(),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function validatedImportItem(array $item): array
    {
        if (empty($item['project_id']) && ! empty($item['project'])) {
            $project = Project::query()->firstOrCreate(
                ['name' => (string) $item['project']],
                ['color' => '#6366f1'],
            );
            $item['project_id'] = $project->id;
        }

        unset($item['project']);

        if (isset($item['notification_channel_names']) && is_array($item['notification_channel_names'])) {
            $item['notification_channels'] = NotificationChannel::query()
                ->whereIn('name', $item['notification_channel_names'])
                ->pluck('id')
                ->all();
            unset($item['notification_channel_names']);
        }

        $subRequest = MonitorRequest::create(
            '/api/v1/monitors',
            'POST',
            $item,
            [],
            [],
            ['HTTP_ACCEPT' => 'application/json'],
        );
        $subRequest->setContainer(app());
        $subRequest->setRedirector(app('redirect'));
        $subRequest->validateResolved();

        return $subRequest->validated();
    }
}
