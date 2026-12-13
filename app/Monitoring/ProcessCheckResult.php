<?php

namespace App\Monitoring;

use App\Enums\IncidentStatus;
use App\Enums\IncidentUpdateStatus;
use App\Enums\MonitorStatus;
use App\Models\Agent;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\MonitorDailyStat;
use App\Models\MonitorRegion;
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

            $this->recordDailyStat($monitor, $result, $now);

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

            $monitor->save();

            return [
                'check' => $check,
                'opened' => $openedIncident,
                'resolved' => $resolvedIncident,
            ];
        });

        if ($outcome['opened'] instanceof Incident) {
            $this->alerts->incidentOpened($outcome['opened']);
            $this->statusPages->incidentOpened($outcome['opened']);
        }

        if ($outcome['resolved'] instanceof Incident) {
            $this->alerts->incidentResolved($outcome['resolved']);
            $this->statusPages->incidentResolved($outcome['resolved']);
        }

        return $outcome['check'];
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
