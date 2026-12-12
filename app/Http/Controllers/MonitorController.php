<?php

namespace App\Http\Controllers;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Http\Requests\MonitorBulkRequest;
use App\Http\Requests\MonitorRequest;
use App\Jobs\RunMonitorCheck;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Models\Project;
use App\Models\Tag;
use App\Support\IncidentPresenter;
use App\Support\MonitorPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MonitorController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Monitor::query()
            ->with([
                'project',
                'tags',
                'activeMaintenance',
                'dailyStats' => fn ($stats) => $stats->where('date', '>=', now()->subDays(29)->toDateString()),
            ])
            ->orderBy('name');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($query) use ($term): void {
                $query->where('name', 'like', $term)
                    ->orWhere('url', 'like', $term);
            });
        }

        if ($request->filled('project')) {
            $query->where('project_id', $request->integer('project'));
        }

        if ($request->filled('status')) {
            match ($request->string('status')->toString()) {
                'up' => $query->where('is_active', true)->where('status', MonitorStatus::Up->value),
                'down' => $query->where('is_active', true)->where('status', MonitorStatus::Down->value),
                'pending' => $query->where('is_active', true)->where('status', MonitorStatus::Pending->value),
                'paused' => $query->where('is_active', false),
                default => null,
            };
        }

        if ($request->filled('tag')) {
            $tag = mb_strtolower(trim($request->string('tag')->toString()));
            $query->whereHas('tags', fn ($tags) => $tags->where('name', $tag));
        }

        return Inertia::render('Monitors/Index', [
            'monitors' => $query->get()
                ->map(fn (Monitor $monitor): array => MonitorPresenter::payload($monitor, 30))
                ->values(),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => Tag::query()
                ->has('monitors')
                ->withCount('monitors')
                ->orderBy('name')
                ->get(['id', 'name']),
            'savedViews' => $request->user()->savedViews()
                ->orderBy('name')
                ->get(['id', 'name', 'filters']),
            'filters' => $request->only(['q', 'project', 'status', 'tag']),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Monitors/Create', [
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'color']),
            'channels' => NotificationChannel::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type']),
            'defaultProjectId' => $request->integer('project') ?: null,
        ]);
    }

    public function store(MonitorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $channelIds = $data['notification_channels'] ?? [];
        $tagNames = $data['tags'] ?? [];
        unset($data['notification_channels'], $data['tags']);

        $data = $this->normalize($data);
        $data['next_check_at'] = $data['is_active'] ? $this->initialNextCheckAt($data) : null;

        $monitor = Monitor::create($data);
        $monitor->notificationChannels()->sync($channelIds);
        $this->syncTags($monitor, $tagNames);

        return redirect()
            ->route('monitors.show', $monitor)
            ->with('success', $monitor->type === MonitorType::Heartbeat
                ? __('Heartbeat monitörü oluşturuldu. Ping adresini kopyalayıp cron veya yedekleme işine ekle.')
                : __('Monitör oluşturuldu. İlk kontrol kısa süre içinde yapılacak.'));
    }

    public function show(Monitor $monitor): Response
    {
        $monitor->load([
            'project',
            'notificationChannels',
            'activeMaintenance',
            'maintenanceWindows' => fn ($windows) => $windows->latest('starts_at')->limit(10),
            'dailyStats' => fn ($stats) => $stats->where('date', '>=', now()->subDays(89)->toDateString()),
        ]);

        $series = MonitorPresenter::series($monitor, 90);
        $checks = $monitor->checks()
            ->where('checked_at', '>=', now()->subDay())
            ->orderBy('checked_at')
            ->get(['status', 'response_time_ms', 'status_code', 'checked_at']);

        $step = max(1, (int) ceil($checks->count() / 240));
        $responseSeries = $checks->values()
            ->filter(fn ($check, int $index): bool => $index % $step === 0 || $check->status === MonitorStatus::Down)
            ->map(fn ($check): array => [
                't' => $check->checked_at->toIso8601String(),
                'ms' => $check->response_time_ms,
                'status' => $check->status->value,
            ])
            ->values();

        $incidents = $monitor->incidents()
            ->with(['monitor.project'])
            ->latest('started_at')
            ->limit(20)
            ->get();

        $logs = NotificationLog::query()
            ->with('channel')
            ->where('monitor_id', $monitor->id)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (NotificationLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'status' => $log->status,
                'error' => $log->error,
                'channel' => $log->channel?->name,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->values();

        $payload = MonitorPresenter::payload($monitor, 90);

        return Inertia::render('Monitors/Show', [
            'monitor' => [
                ...$payload,
                'method' => $monitor->method,
                'expected_status_code' => $monitor->expected_status_code,
                'keyword' => $monitor->keyword,
                'keyword_case_sensitive' => $monitor->keyword_case_sensitive,
                'port' => $monitor->port,
                'failure_threshold' => $monitor->failure_threshold,
                'recovery_threshold' => $monitor->recovery_threshold,
                'verify_ssl' => $monitor->verify_ssl,
                'follow_redirects' => $monitor->follow_redirects,
                'ssl_expiry_threshold_days' => $monitor->ssl_expiry_threshold_days,
                'ssl_expires_at' => $monitor->ssl_expires_at?->toIso8601String(),
                'ssl_issuer' => $monitor->ssl_issuer,
                'heartbeat_url' => $monitor->heartbeatUrl(),
                'last_ping_at' => $monitor->last_ping_at?->toIso8601String(),
                'heartbeat_grace_seconds' => $monitor->heartbeat_grace_seconds,
                'consecutive_failures' => $monitor->consecutive_failures,
                'consecutive_successes' => $monitor->consecutive_successes,
                'next_check_at' => $monitor->next_check_at?->toIso8601String(),
                'maintenance' => $monitor->activeMaintenance !== null
                    ? [
                        'id' => $monitor->activeMaintenance->id,
                        'title' => $monitor->activeMaintenance->title,
                        'description' => $monitor->activeMaintenance->description,
                        'starts_at' => $monitor->activeMaintenance->starts_at?->toIso8601String(),
                        'ends_at' => $monitor->activeMaintenance->ends_at?->toIso8601String(),
                    ]
                    : null,
                'maintenance_windows' => $monitor->maintenanceWindows->map(fn ($window): array => [
                    'id' => $window->id,
                    'title' => $window->title,
                    'description' => $window->description,
                    'starts_at' => $window->starts_at?->toIso8601String(),
                    'ends_at' => $window->ends_at?->toIso8601String(),
                    'status' => $window->status(),
                    'status_label' => $window->statusLabel(),
                ])->values(),
                'channels' => $monitor->notificationChannels->map(fn (NotificationChannel $channel): array => [
                    'id' => $channel->id,
                    'name' => $channel->name,
                    'type' => $channel->type->value,
                    'type_label' => $channel->type->label(),
                ])->values(),
            ],
            'uptime' => [
                'today' => MonitorPresenter::uptimeFromSeries($series, 1),
                '7d' => MonitorPresenter::uptimeFromSeries($series, 7),
                '30d' => MonitorPresenter::uptimeFromSeries($series, 30),
                '90d' => MonitorPresenter::uptimeFromSeries($series, 90),
            ],
            'responseSeries' => $responseSeries,
            'incidents' => $incidents->map(fn ($incident): array => IncidentPresenter::payload($incident))->values(),
            'logs' => $logs,
        ]);
    }

    public function edit(Monitor $monitor): Response
    {
        $monitor->load(['notificationChannels', 'tags']);

        return Inertia::render('Monitors/Edit', [
            'monitor' => [
                'id' => $monitor->id,
                'project_id' => $monitor->project_id,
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
                'verify_ssl' => $monitor->verify_ssl,
                'follow_redirects' => $monitor->follow_redirects,
                'ssl_expiry_threshold_days' => $monitor->ssl_expiry_threshold_days,
                'dns_record_type' => $monitor->dns_record_type,
                'expected_dns_value' => $monitor->expected_dns_value,
                'domain_expires_at' => $monitor->domain_expires_at?->toIso8601String(),
                'domain_expiry_threshold_days' => $monitor->domain_expiry_threshold_days,
                'expected_response_headers' => $monitor->expected_response_headers ?? [],
                'json_path' => $monitor->json_path,
                'json_expected' => $monitor->json_expected,
                'heartbeat_grace_seconds' => $monitor->heartbeat_grace_seconds,
                'is_active' => $monitor->is_active,
                'failure_threshold' => $monitor->failure_threshold,
                'recovery_threshold' => $monitor->recovery_threshold,
                'notification_channels' => $monitor->notificationChannels->pluck('id')->values(),
                'tags' => $monitor->tags->pluck('name')->implode(', '),
            ],
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'color']),
            'channels' => NotificationChannel::query()->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }

    public function update(MonitorRequest $request, Monitor $monitor): RedirectResponse
    {
        $wasActive = $monitor->is_active;
        $data = $request->validated();
        $channelIds = $data['notification_channels'] ?? [];
        $tagNames = $data['tags'] ?? [];
        unset($data['notification_channels'], $data['tags']);

        $data = $this->normalize($data);

        if (! $data['is_active']) {
            $data['next_check_at'] = null;
        } elseif (! $wasActive) {
            $data['next_check_at'] = $this->initialNextCheckAt($data);
        } elseif ($data['type'] === MonitorType::Heartbeat->value
            && ($monitor->type !== MonitorType::Heartbeat
                || $monitor->interval_seconds !== $data['interval_seconds']
                || $monitor->heartbeat_grace_seconds !== $data['heartbeat_grace_seconds'])) {
            $data['next_check_at'] = $this->initialNextCheckAt($data);
        } elseif ($data['type'] !== MonitorType::Heartbeat->value
            && $monitor->type === MonitorType::Heartbeat) {
            $data['next_check_at'] = now();
        }

        $monitor->update($data);
        $monitor->notificationChannels()->sync($channelIds);
        $this->syncTags($monitor, $tagNames);

        return back()->with('success', __('Monitör güncellendi.'));
    }

    public function destroy(Monitor $monitor): RedirectResponse
    {
        $monitor->delete();

        return redirect()->route('monitors.index')->with('success', __('Monitör silindi.'));
    }

    public function toggle(Monitor $monitor): RedirectResponse
    {
        $monitor->is_active = ! $monitor->is_active;
        $monitor->next_check_at = $monitor->is_active
            ? ($monitor->type === MonitorType::Heartbeat
                ? now()->addSeconds($monitor->interval_seconds + $monitor->heartbeat_grace_seconds)
                : now())
            : null;
        $monitor->save();

        return back()->with('success', $monitor->is_active ? __('İzleme devam ediyor.') : __('İzleme duraklatıldı.'));
    }

    public function clone(Monitor $monitor): RedirectResponse
    {
        $copy = $monitor->replicate();
        $copy->name = Str::limit($monitor->name.' (kopya)', 120, '');
        $copy->status = MonitorStatus::Pending;
        $copy->consecutive_failures = 0;
        $copy->consecutive_successes = 0;
        $copy->last_checked_at = null;
        $copy->last_status_code = null;
        $copy->last_response_time_ms = null;
        $copy->last_error = null;
        $copy->last_ping_at = null;
        $copy->next_check_at = $copy->is_active
            ? $this->initialNextCheckAt(['type' => $copy->type->value, 'interval_seconds' => $copy->interval_seconds, 'heartbeat_grace_seconds' => $copy->heartbeat_grace_seconds])
            : null;

        if ($copy->type === MonitorType::Heartbeat) {
            $copy->heartbeat_token = Str::random(48);
        }

        $copy->save();
        $copy->notificationChannels()->sync($monitor->notificationChannels()->pluck('notification_channels.id')->all());
        $copy->tags()->sync($monitor->tags()->pluck('tags.id')->all());

        return redirect()->route('monitors.show', $copy)->with('success', __('Monitör klonlandı.'));
    }

    public function checkNow(Monitor $monitor): RedirectResponse
    {
        if ($monitor->type === MonitorType::Heartbeat) {
            return back()->with('error', __('Heartbeat monitörleri ping bekler; manuel kontrol yapılamaz.'));
        }

        RunMonitorCheck::dispatch($monitor);

        return back()->with('success', __('Kontrol kuyruğa alındı. Sonuç birkaç saniye içinde görünecek.'));
    }

    public function bulk(MonitorBulkRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $monitors = Monitor::query()->whereIn('id', $validated['monitor_ids'])->get();
        $count = $monitors->count();

        return match ($validated['action']) {
            'pause' => $this->bulkPause($monitors, $count),
            'resume' => $this->bulkResume($monitors, $count),
            'check' => $this->bulkCheck($monitors),
            'delete' => $this->bulkDelete($monitors, $count),
            'assign_project' => $this->bulkAssignProject($monitors, $count, $validated['project_id'] ?? null),
        };
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     */
    private function bulkPause($monitors, int $count): RedirectResponse
    {
        $monitors->each(fn (Monitor $monitor) => $monitor->forceFill([
            'is_active' => false,
            'next_check_at' => null,
        ])->save());

        return back()->with('success', __(':count monitör duraklatıldı', ['count' => $count]));
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     */
    private function bulkResume($monitors, int $count): RedirectResponse
    {
        $monitors->each(function (Monitor $monitor): void {
            $monitor->forceFill([
                'is_active' => true,
                'next_check_at' => $monitor->type === MonitorType::Heartbeat
                    ? now()->addSeconds($monitor->interval_seconds + $monitor->heartbeat_grace_seconds)
                    : now(),
            ])->save();
        });

        return back()->with('success', __(':count monitör aktifleştirildi', ['count' => $count]));
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     */
    private function bulkCheck($monitors): RedirectResponse
    {
        $eligible = $monitors->filter(
            fn (Monitor $monitor): bool => $monitor->is_active && $monitor->type !== MonitorType::Heartbeat,
        );

        if ($eligible->isEmpty()) {
            return back()->with('error', __('Kontrol edilebilecek monitör yok.'));
        }

        $eligible->each(fn (Monitor $monitor) => RunMonitorCheck::dispatch($monitor));

        return back()->with('success', __(':count monitör için kontrol kuyruğa alındı', ['count' => $eligible->count()]));
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     */
    private function bulkDelete($monitors, int $count): RedirectResponse
    {
        $monitors->each(fn (Monitor $monitor) => $monitor->delete());

        return back()->with('success', __(':count monitör silindi', ['count' => $count]));
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     */
    private function bulkAssignProject($monitors, int $count, ?int $projectId): RedirectResponse
    {
        $monitors->each(fn (Monitor $monitor) => $monitor->forceFill(['project_id' => $projectId])->save());

        return back()->with('success', __(':count monitör projeye taşındı', ['count' => $count]));
    }

    /**
     * @param  array<int, string>  $names
     */
    private function syncTags(Monitor $monitor, array $names): void
    {
        $ids = collect($names)
            ->map(fn (string $name): int => Tag::query()->firstOrCreate(['name' => $name])->id)
            ->all();

        $monitor->tags()->sync($ids);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $type = MonitorType::from((string) $data['type']);

        if ($type === MonitorType::Port) {
            $host = parse_url((string) $data['url'], PHP_URL_HOST) ?: (string) $data['url'];
            $data['url'] = trim($host, '[]');
            $data['method'] = 'GET';
            $data['expected_status_code'] = 200;
            $data['keyword'] = null;
        }

        if ($type === MonitorType::Ssl) {
            $url = (string) $data['url'];

            if (! str_contains($url, '://')) {
                $url = 'ssl://'.$url;
            }

            $host = parse_url($url, PHP_URL_HOST) ?: (string) $data['url'];
            $data['url'] = trim($host, '[]');
            $data['port'] = (int) ($data['port'] ?? 443);
            $data['method'] = 'GET';
            $data['expected_status_code'] = 200;
            $data['keyword'] = null;
            $data['follow_redirects'] = false;
        }

        if ($type === MonitorType::Heartbeat) {
            $data['url'] = '';
            $data['method'] = 'GET';
            $data['expected_status_code'] = 200;
            $data['keyword'] = null;
            $data['port'] = null;
            $data['verify_ssl'] = false;
            $data['follow_redirects'] = false;
        }

        if ($type === MonitorType::Dns || $type === MonitorType::Domain) {
            $url = (string) $data['url'];
            if (! str_contains($url, '://')) {
                $url = 'https://'.$url;
            }
            $host = parse_url($url, PHP_URL_HOST) ?: (string) $data['url'];
            $data['url'] = trim($host, '[]');
            $data['method'] = 'GET';
            $data['expected_status_code'] = 200;
            $data['keyword'] = null;
            $data['port'] = null;
            $data['follow_redirects'] = false;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function initialNextCheckAt(array $data): Carbon
    {
        if ($data['type'] === MonitorType::Heartbeat->value) {
            return now()->addSeconds((int) $data['interval_seconds'] + (int) $data['heartbeat_grace_seconds']);
        }

        return now();
    }
}
