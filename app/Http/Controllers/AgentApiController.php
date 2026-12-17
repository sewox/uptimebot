<?php

namespace App\Http\Controllers;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Agent;
use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\ProcessCheckResult;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentApiController extends Controller
{
    public function checks(Request $request): JsonResponse
    {
        /** @var Agent $agent */
        $agent = $request->attributes->get('agent');

        $monitors = Monitor::query()
            ->with(['project', 'regions' => fn ($query) => $query->where('is_active', true)])
            ->where('is_active', true)
            ->where('type', '!=', MonitorType::Heartbeat->value)
            ->whereHas('regions', function ($query) use ($agent): void {
                $query->where('is_active', true)
                    ->whereNotIn('code', Agent::LOCAL_CODES);

                if (! empty($agent->regions)) {
                    $query->whereIn('code', $agent->regions);
                }
            })
            ->orderBy('name')
            ->get();

        return response()->json([
            'agent' => [
                'id' => $agent->id,
                'name' => $agent->name,
                'regions' => $agent->regions ?? [],
            ],
            'checks' => $monitors->map(function (Monitor $monitor) use ($agent): array {
                $region = $monitor->regions->first(
                    fn ($row): bool => ! in_array($row->code, Agent::LOCAL_CODES, true)
                        && $agent->servesRegion($row->code),
                );

                return [
                    'monitor_id' => $monitor->id,
                    'name' => $monitor->name,
                    'type' => $monitor->type->value,
                    'url' => $monitor->url,
                    'method' => $monitor->method,
                    'expected_status_code' => $monitor->expected_status_code,
                    'keyword' => $monitor->keyword,
                    'keyword_case_sensitive' => $monitor->keyword_case_sensitive,
                    'port' => $monitor->port,
                    'timeout_seconds' => $monitor->timeout_seconds,
                    'interval_seconds' => $monitor->interval_seconds,
                    'verify_ssl' => $monitor->verify_ssl,
                    'follow_redirects' => $monitor->follow_redirects,
                    'headers' => $monitor->headers ?? [],
                    'auth_type' => $monitor->auth_type,
                    'auth_username' => $monitor->auth_username,
                    'auth_password' => $monitor->auth_password,
                    'post_body' => $monitor->post_body,
                    'max_response_time_ms' => $monitor->max_response_time_ms,
                    'expected_body' => $monitor->expected_body,
                    'expected_body_regex' => $monitor->expected_body_regex,
                    'ssl_expiry_threshold_days' => $monitor->ssl_expiry_threshold_days,
                    'dns_record_type' => $monitor->dns_record_type,
                    'docker_endpoint' => $monitor->docker_endpoint,
                    'docker_container' => $monitor->docker_container,
                    'docker_expected_status' => $monitor->docker_expected_status,
                    'expected_dns_value' => $monitor->expected_dns_value,
                    'domain_expiry_threshold_days' => $monitor->domain_expiry_threshold_days,
                    'expected_response_headers' => $monitor->expected_response_headers ?? [],
                    'json_path' => $monitor->json_path,
                    'json_expected' => $monitor->json_expected,
                    'region_code' => $region?->code,
                    'region_id' => $region?->id,
                ];
            })->values(),
        ]);
    }

    public function results(Request $request, ProcessCheckResult $processor): JsonResponse
    {
        /** @var Agent $agent */
        $agent = $request->attributes->get('agent');

        $validated = $request->validate([
            'results' => ['required', 'array', 'min:1', 'max:50'],
            'results.*.monitor_id' => ['required', 'integer'],
            'results.*.region_code' => ['nullable', 'string', 'max:20'],
            'results.*.status' => ['required', 'string', 'in:up,down'],
            'results.*.status_code' => ['nullable', 'integer'],
            'results.*.response_time_ms' => ['nullable', 'integer', 'min:0'],
            'results.*.error_message' => ['nullable', 'string', 'max:1000'],
            'results.*.cause' => ['nullable', 'string', 'max:100'],
            'results.*.ssl_expires_at' => ['nullable', 'date'],
            'results.*.ssl_issuer' => ['nullable', 'string', 'max:255'],
            'results.*.domain_expires_at' => ['nullable', 'date'],
        ]);

        $processed = 0;
        $skipped = 0;

        foreach ($validated['results'] as $result) {
            $monitor = Monitor::query()->with('regions')->find($result['monitor_id']);

            if ($monitor === null || ! $monitor->is_active) {
                $skipped++;

                continue;
            }

            $region = $monitor->regions->first(function ($row) use ($agent, $result): bool {
                if (! $row->is_active || in_array($row->code, Agent::LOCAL_CODES, true)) {
                    return false;
                }

                if (isset($result['region_code']) && $result['region_code'] !== '') {
                    return $row->code === $result['region_code'] && $agent->servesRegion($row->code);
                }

                return $agent->servesRegion($row->code);
            });

            if ($region === null) {
                $skipped++;

                continue;
            }

            $processor->handle($monitor, new CheckResult(
                status: MonitorStatus::from($result['status']),
                statusCode: $result['status_code'] ?? null,
                responseTimeMs: $result['response_time_ms'] ?? null,
                errorMessage: $result['error_message'] ?? null,
                cause: $result['cause'] ?? null,
                sslExpiresAt: isset($result['ssl_expires_at'])
                    ? CarbonImmutable::parse($result['ssl_expires_at'])->setTimezone(config('app.timezone'))
                    : null,
                sslIssuer: $result['ssl_issuer'] ?? null,
                domainExpiresAt: isset($result['domain_expires_at'])
                    ? CarbonImmutable::parse($result['domain_expires_at'])->setTimezone(config('app.timezone'))
                    : null,
            ), $region, $agent);

            $processed++;
        }

        return response()->json(['processed' => $processed, 'skipped' => $skipped]);
    }
}
