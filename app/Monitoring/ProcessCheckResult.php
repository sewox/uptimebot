<?php

namespace App\Monitoring;

use App\Enums\IncidentStatus;
use App\Enums\IncidentUpdateStatus;
use App\Enums\MonitorStatus;
use App\Models\Agent;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\MonitorCheckDecision;
use App\Models\MonitorDailyStat;
use App\Models\MonitorRegion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProcessCheckResult
{
    public function __construct(
        private readonly AlertNotifier $alerts,
        private readonly StatusPageNotifier $statusPages,
    ) {}

    public function handle(Monitor $monitor, CheckResult $result, ?MonitorRegion $region = null, ?Agent $agent = null): Check
    {
        $inMaintenance = $monitor->isInMaintenance();

        /** @var array{check: Check, opened: Incident|null, resolved: Incident|null} $outcome */
        $outcome = DB::transaction(function () use ($monitor, $result, $inMaintenance, $region, $agent): array {
            $now = now();

            $check = $monitor->checks()->create([
                'region_id' => $region?->id,
                'agent_id' => $agent?->id,
                'status' => $result->status,
                'status_code' => $result->statusCode,
                'response_time_ms' => $result->responseTimeMs,
                'error_message' => $result->errorMessage,
                'checked_at' => $now,
            ]);

            $monitor->last_checked_at = $now;
            $monitor->next_check_at = $now->copy()->addSeconds($monitor->interval_seconds);
            $monitor->last_status_code = $result->statusCode;
            $monitor->last_response_time_ms = $result->responseTimeMs;

            if ($result->sslExpiresAt !== null) {
                $monitor->ssl_expires_at = $result->sslExpiresAt;
                $monitor->ssl_issuer = $result->sslIssuer;
            }

            if ($result->domainExpiresAt !== null) {
                $monitor->domain_expires_at = $result->domainExpiresAt;
            }

            $openedIncident = null;
            $resolvedIncident = null;

            if ($this->usesQuorum($monitor)) {
                $decided = $this->tryDecide($monitor, $this->bucketStart($now, $monitor->interval_seconds), false);

                if ($decided !== null) {
                    $this->recordDailyStat($monitor, $decided, $now);
                    ['opened' => $openedIncident, 'resolved' => $resolvedIncident] = $this->applyOutcome($monitor, $decided, $inMaintenance, $now);
                }
            } else {
                $this->recordDailyStat($monitor, $result, $now);
                ['opened' => $openedIncident, 'resolved' => $resolvedIncident] = $this->applyOutcome($monitor, $result, $inMaintenance, $now);
            }

            $monitor->save();

            return [
                'check' => $check,
                'opened' => $openedIncident,
                'resolved' => $resolvedIncident,
            ];
        });

        $this->notifyOutcome($outcome);

        return $outcome['check'];
    }

    /**
     * Decide any quorum buckets whose voting window has expired.
     * Returns the number of decisions applied.
     */
    public function decidePendingBuckets(): int
    {
        $now = now();
        $decided = 0;

        $monitors = Monitor::query()
            ->where('is_active', true)
            ->with(['regions' => fn ($query) => $query->where('is_active', true)])
            ->get()
            ->filter(fn (Monitor $monitor): bool => $this->usesQuorum($monitor));

        foreach ($monitors as $monitor) {
            $interval = max(1, $monitor->interval_seconds);
            $since = $now->copy()->subSeconds($interval * 3);

            $bucketStarts = $monitor->checks()
                ->where('checked_at', '>=', $since)
                ->orderBy('checked_at')
                ->pluck('checked_at')
                ->map(fn ($checkedAt): CarbonImmutable => $this->bucketStart(CarbonImmutable::instance($checkedAt), $interval))
                ->unique(fn (CarbonImmutable $bucket): string => $bucket->toIso8601String())
                ->values();

            foreach ($bucketStarts as $bucketStart) {
                if ($bucketStart->copy()->addSeconds($interval + 120)->gt($now)) {
                    continue;
                }

                $outcome = DB::transaction(function () use ($monitor, $bucketStart, $now): ?array {
                    $result = $this->tryDecide($monitor, $bucketStart, true);

                    if ($result === null) {
                        return null;
                    }

                    $this->recordDailyStat($monitor, $result, $now);
                    $applied = $this->applyOutcome($monitor, $result, $monitor->isInMaintenance(), $now);
                    $monitor->save();

                    return $applied;
                });

                if ($outcome !== null) {
                    $decided++;
                    $this->notifyOutcome($outcome);
                }
            }
        }

        return $decided;
    }

    /**
     * @return array{opened: Incident|null, resolved: Incident|null}
     */
    private function applyOutcome(Monitor $monitor, CheckResult $result, bool $inMaintenance, \DateTimeInterface $now): array
    {
        $openedIncident = null;
        $resolvedIncident = null;

        if ($result->status === MonitorStatus::Up) {
            $monitor->consecutive_failures = 0;
            $monitor->consecutive_successes++;
            $monitor->last_error = null;

            if ($monitor->status === MonitorStatus::Down
                && $monitor->consecutive_successes >= $monitor->recovery_threshold) {
                $monitor->status = MonitorStatus::Up;
                $resolvedIncident = $this->resolveIncident($monitor, $now);
            } elseif ($monitor->status === MonitorStatus::Pending) {
                $monitor->status = MonitorStatus::Up;
            }
        } else {
            $monitor->consecutive_successes = 0;
            $monitor->consecutive_failures++;
            $monitor->last_error = $result->errorMessage;

            if (! $inMaintenance
                && $monitor->consecutive_failures >= $monitor->failure_threshold) {
                $monitor->status = MonitorStatus::Down;
                $openedIncident = $this->openIncident($monitor, $result, $now);
            }
        }

        return ['opened' => $openedIncident, 'resolved' => $resolvedIncident];
    }

    /**
     * @param  array{opened: Incident|null, resolved: Incident|null}  $outcome
     */
    private function notifyOutcome(array $outcome): void
    {
        if (($outcome['opened'] ?? null) instanceof Incident) {
            $this->alerts->incidentOpened($outcome['opened']);
            $this->statusPages->incidentOpened($outcome['opened']);
        }

        if (($outcome['resolved'] ?? null) instanceof Incident) {
            $this->alerts->incidentResolved($outcome['resolved']);
            $this->statusPages->incidentResolved($outcome['resolved']);
        }
    }

    private function usesQuorum(Monitor $monitor): bool
    {
        return $this->expectedRegionKeys($monitor)->count() > 1;
    }

    /**
     * @return Collection<int, string>
     */
    private function expectedRegionKeys(Monitor $monitor): Collection
    {
        $regions = $monitor->relationLoaded('regions')
            ? $monitor->regions->where('is_active', true)
            : $monitor->regions()->where('is_active', true)->get();

        if ($regions->isEmpty()) {
            return collect(['local']);
        }

        return $regions
            ->map(fn (MonitorRegion $region): string => $this->canonicalRegionCode($region->code))
            ->unique()
            ->values();
    }

    private function canonicalRegionCode(?string $code): string
    {
        return in_array($code, Agent::LOCAL_CODES, true) || $code === null || $code === ''
            ? 'local'
            : $code;
    }

    private function bucketStart(\DateTimeInterface $time, int $intervalSeconds): CarbonImmutable
    {
        $intervalSeconds = max(1, $intervalSeconds);
        $timestamp = (int) floor($time->getTimestamp() / $intervalSeconds) * $intervalSeconds;

        return CarbonImmutable::createFromTimestampUTC($timestamp)->setTimezone(config('app.timezone'));
    }

    private function tryDecide(Monitor $monitor, CarbonImmutable $bucketStart, bool $force): ?CheckResult
    {
        $expectedKeys = $this->expectedRegionKeys($monitor);

        if ($expectedKeys->count() <= 1) {
            return null;
        }

        if (MonitorCheckDecision::query()
            ->where('monitor_id', $monitor->id)
            ->where('bucket_start', $bucketStart)
            ->exists()) {
            return null;
        }

        $interval = max(1, $monitor->interval_seconds);
        $bucketEnd = $bucketStart->copy()->addSeconds($interval);

        $checks = $monitor->checks()
            ->with('region')
            ->where('checked_at', '>=', $bucketStart)
            ->where('checked_at', '<', $bucketEnd)
            ->orderBy('checked_at')
            ->get();

        $latestByRegion = [];

        foreach ($checks as $check) {
            $key = $this->canonicalRegionCode($check->region?->code);
            $latestByRegion[$key] = $check;
        }

        if (! $force && $expectedKeys->diff(array_keys($latestByRegion))->isNotEmpty()) {
            return null;
        }

        if ($latestByRegion === []) {
            return null;
        }

        $downVotes = collect($latestByRegion)->filter(
            fn (Check $check): bool => $check->status === MonitorStatus::Down,
        )->count();
        $upVotes = count($latestByRegion) - $downVotes;
        $decidedStatus = $downVotes > $upVotes ? MonitorStatus::Down : MonitorStatus::Up;

        $representative = collect($latestByRegion)->first(
            fn (Check $check): bool => $check->status === $decidedStatus,
        ) ?? collect($latestByRegion)->first();

        MonitorCheckDecision::query()->create([
            'monitor_id' => $monitor->id,
            'bucket_start' => $bucketStart,
            'result_status' => $decidedStatus->value,
            'decided_at' => now(),
        ]);

        return new CheckResult(
            status: $decidedStatus,
            statusCode: $representative->status_code,
            responseTimeMs: $representative->response_time_ms,
            errorMessage: $representative->error_message,
        );
    }

    private function recordDailyStat(Monitor $monitor, CheckResult $result, \DateTimeInterface $now): void
    {
        $stat = MonitorDailyStat::firstOrCreate(
            [
                'monitor_id' => $monitor->id,
                'date' => $now->copy()->startOfDay(),
            ],
            [
                'total_checks' => 0,
                'successful_checks' => 0,
                'avg_response_time_ms' => null,
            ],
        );

        $previousTotal = $stat->total_checks;

        if ($result->responseTimeMs !== null) {
            $previousSum = ($stat->avg_response_time_ms ?? 0) * $previousTotal;
            $stat->avg_response_time_ms = (int) round(($previousSum + $result->responseTimeMs) / ($previousTotal + 1));
        }

        $stat->total_checks = $previousTotal + 1;

        if ($result->status === MonitorStatus::Up) {
            $stat->successful_checks++;
        }

        $stat->save();
    }

    private function openIncident(Monitor $monitor, CheckResult $result, \DateTimeInterface $now): ?Incident
    {
        if ($monitor->incidents()->open()->exists()) {
            return null;
        }

        $incident = $monitor->incidents()->create([
            'status' => IncidentStatus::Open,
            'cause' => $result->cause,
            'message' => $result->errorMessage,
            'started_at' => $now,
        ]);

        $incident->updates()->create([
            'status' => IncidentUpdateStatus::Investigating,
            'body' => $result->errorMessage ?? 'Kesinti otomatik olarak tespit edildi.',
            'is_public' => true,
        ]);

        return $incident->fresh(['monitor.project', 'updates']);
    }

    private function resolveIncident(Monitor $monitor, \DateTimeInterface $now): ?Incident
    {
        $incident = $monitor->incidents()->open()->latest('started_at')->first();

        if ($incident === null) {
            return null;
        }

        $incident->update([
            'status' => IncidentStatus::Resolved,
            'resolved_at' => $now,
            'duration_seconds' => (int) $incident->started_at->diffInSeconds($now),
        ]);

        $incident->updates()->create([
            'status' => IncidentUpdateStatus::Resolved,
            'body' => __('Hizmet yeniden çalışıyor.'),
            'is_public' => true,
        ]);

        return $incident->fresh(['monitor.project', 'updates']);
    }
}
