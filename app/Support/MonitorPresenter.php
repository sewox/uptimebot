<?php

namespace App\Support;

use App\Models\Monitor;
use App\Models\MonitorDailyStat;
use App\Models\Tag;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class MonitorPresenter
{
    /**
     * @return array<int, array{date: string, uptime: float|null, avg_response_time_ms: int|null, total_checks: int, successful_checks: int, downtime_seconds: int}>
     */
    public static function series(Monitor $monitor, int $days): array
    {
        /** @var Collection<int, MonitorDailyStat> $stats */
        $stats = $monitor->relationLoaded('dailyStats')
            ? $monitor->dailyStats
            : $monitor->dailyStats()
                ->where('date', '>=', now()->subDays($days - 1)->toDateString())
                ->get();

        $byDate = $stats->keyBy(fn (MonitorDailyStat $stat): string => $stat->date->toDateString());

        $rangeStart = now()->subDays($days - 1)->startOfDay();
        $rangeEnd = now();
        $incidents = $monitor->exists
            ? $monitor->incidents()
                ->where('started_at', '<=', $rangeEnd)
                ->where(fn ($query) => $query->whereNull('resolved_at')->orWhere('resolved_at', '>=', $rangeStart))
                ->get(['started_at', 'resolved_at'])
            : collect();

        $series = [];

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $date = now()->subDays($offset)->toDateString();
            $stat = $byDate->get($date);
            $dayStart = Carbon::parse($date)->startOfDay();
            $dayEnd = $dayStart->copy()->addDay();

            $downtimeSeconds = 0;

            foreach ($incidents as $incident) {
                $overlapStart = $incident->started_at->gt($dayStart) ? $incident->started_at : $dayStart;
                $resolvedAt = $incident->resolved_at ?? $rangeEnd;
                $overlapEnd = $resolvedAt->lt($dayEnd) ? $resolvedAt : $dayEnd;

                if ($overlapEnd->gt($overlapStart)) {
                    $downtimeSeconds += (int) $overlapStart->diffInSeconds($overlapEnd);
                }
            }

            $series[] = [
                'date' => $date,
                'uptime' => $stat?->uptimePercentage(),
                'avg_response_time_ms' => $stat?->avg_response_time_ms,
                'total_checks' => $stat?->total_checks ?? 0,
                'successful_checks' => $stat?->successful_checks ?? 0,
                'downtime_seconds' => $downtimeSeconds,
            ];
        }

        return $series;
    }

    /**
     * @param  array<int, array{date: string, uptime: mixed, avg_response_time_ms: mixed, total_checks: int, successful_checks: int, downtime_seconds?: int}>  $series
     */
    public static function uptimeFromSeries(array $series, int $days): ?float
    {
        $slice = array_slice($series, -$days);
        $totalChecks = array_sum(array_column($slice, 'total_checks'));

        if ($totalChecks === 0) {
            return null;
        }

        $successful = array_sum(array_column($slice, 'successful_checks'));

        return round($successful / $totalChecks * 100, 2);
    }

    private static function slaBreach(Monitor $monitor, array $series, int $days): bool
    {
        if ($monitor->sla_percentage === null) {
            return false;
        }

        $uptime = self::uptimeFromSeries($series, $days);

        return $uptime !== null && $uptime < (float) $monitor->sla_percentage;
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(Monitor $monitor, int $days = 30): array
    {
        $series = self::series($monitor, $days);
        $today = $series[count($series) - 1] ?? null;
        $maintenance = $monitor->activeMaintenanceWindow();

        return [
            'id' => $monitor->id,
            'name' => $monitor->name,
            'type' => $monitor->type->value,
            'type_label' => $monitor->type->label(),
            'url' => $monitor->url,
            'display_target' => $monitor->displayTarget(),
            'status' => $monitor->status->value,
            'status_label' => $monitor->status->label(),
            'in_maintenance' => $maintenance !== null,
            'maintenance' => $maintenance === null
                ? null
                : [
                    'id' => $maintenance->id,
                    'title' => $maintenance->title,
                    'description' => $maintenance->description,
                    'starts_at' => $maintenance->starts_at?->toIso8601String(),
                    'ends_at' => $maintenance->ends_at?->toIso8601String(),
                ],
            'is_active' => $monitor->is_active,
            'interval_seconds' => $monitor->interval_seconds,
            'timeout_seconds' => $monitor->timeout_seconds,
            'headers' => $monitor->headers,
            'auth_type' => $monitor->auth_type,
            'auth_username' => $monitor->auth_username,
            'auth_password' => $monitor->auth_password,
            'post_body' => $monitor->post_body,
            'max_response_time_ms' => $monitor->max_response_time_ms,
            'expected_body' => $monitor->expected_body,
            'expected_body_regex' => $monitor->expected_body_regex,
            'sla_percentage' => $monitor->sla_percentage !== null ? (float) $monitor->sla_percentage : null,
            'sla_breach' => self::slaBreach($monitor, $series, $days),
            'last_checked_at' => $monitor->last_checked_at?->toIso8601String(),
            'last_status_code' => $monitor->last_status_code,
            'last_response_time_ms' => $monitor->last_response_time_ms,
            'last_error' => $monitor->last_error,
            'uptime_today' => $today['uptime'] ?? null,
            'uptime_30d' => self::uptimeFromSeries($series, $days),
            'daily' => $series,
            'project' => $monitor->relationLoaded('project') && $monitor->project !== null
                ? [
                    'id' => $monitor->project->id,
                    'name' => $monitor->project->name,
                    'slug' => $monitor->project->slug,
                    'color' => $monitor->project->color,
                ]
                : null,
            'dns_record_type' => $monitor->dns_record_type,
            'docker_endpoint' => $monitor->docker_endpoint,
            'docker_container' => $monitor->docker_container,
            'docker_expected_status' => $monitor->docker_expected_status,
            'expected_dns_value' => $monitor->expected_dns_value,
            'domain_expires_at' => $monitor->domain_expires_at?->toIso8601String(),
            'domain_expiry_threshold_days' => $monitor->domain_expiry_threshold_days,
            'expected_response_headers' => $monitor->expected_response_headers ?? [],
            'json_path' => $monitor->json_path,
            'json_expected' => $monitor->json_expected,
            'regions' => $monitor->relationLoaded('regions') ? $monitor->regions->pluck('code')->values() : [],
            'tags' => $monitor->relationLoaded('tags')
                ? $monitor->tags->map(fn (Tag $tag): array => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                ])->values()
                : [],
        ];
    }
}
