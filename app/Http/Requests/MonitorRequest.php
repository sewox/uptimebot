<?php

namespace App\Http\Requests;

use App\Enums\MonitorType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MonitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = MonitorType::tryFrom((string) $this->input('type', MonitorType::Http->value))
            ?? MonitorType::Http;
        $usesHttp = $type->usesHttp();

        return [
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_column(MonitorType::cases(), 'value'))],
            'url' => match (true) {
                $type === MonitorType::Heartbeat, $type === MonitorType::Docker => ['nullable', 'string', 'max:255'],
                $type === MonitorType::Domain => ['required', 'string', 'max:255', 'regex:/^(?=.{1,253}$)([a-zA-Z0-9-]{1,63}\.)+[a-zA-Z]{2,}$/'],
                $type === MonitorType::Port, $type === MonitorType::Ssl, $type === MonitorType::Dns => ['required', 'string', 'max:255'],
                default => ['required', 'url:http,https', 'max:2048'],
            },
            'dns_record_type' => ['nullable', Rule::in(['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS'])],
            'docker_endpoint' => ['nullable', 'string', 'max:2048', 'regex:/^(unix|tcp|https?):\/\//'],
            'docker_container' => [Rule::requiredIf($type === MonitorType::Docker), 'nullable', 'string', 'max:255'],
            'docker_expected_status' => ['nullable', Rule::in(['running', 'paused', 'restarting', 'exited', 'dead', 'any'])],
            'expected_dns_value' => ['nullable', 'string', 'max:500'],
            'domain_expiry_threshold_days' => ['nullable', 'integer', 'between:1,365'],
            'expected_response_headers' => ['nullable', 'array', 'max:20'],
            'expected_response_headers.*.name' => ['required_with:expected_response_headers', 'string', 'max:100'],
            'expected_response_headers.*.value' => ['nullable', 'string', 'max:500'],
            'json_path' => ['nullable', 'string', 'max:255'],
            'json_expected' => ['nullable', 'string', 'max:500'],
            'method' => ['nullable', Rule::in(['GET', 'HEAD', 'POST'])],
            'expected_status_code' => [
                Rule::requiredIf($usesHttp),
                'nullable',
                'integer',
                'between:100,599',
            ],
            'keyword' => [
                Rule::requiredIf($type === MonitorType::Keyword),
                'nullable',
                'string',
                'max:255',
            ],
            'keyword_case_sensitive' => ['boolean'],
            'port' => [
                Rule::requiredIf($type->requiresPort()),
                'nullable',
                'integer',
                'between:1,65535',
            ],
            'ssl_expiry_threshold_days' => [
                Rule::requiredIf($type === MonitorType::Ssl),
                'nullable',
                'integer',
                'between:1,365',
            ],
            'heartbeat_grace_seconds' => [
                Rule::requiredIf($type === MonitorType::Heartbeat),
                'nullable',
                'integer',
                'between:30,86400',
            ],
            'interval_seconds' => ['required', 'integer', Rule::in(config('uptime.allowed_intervals'))],
            'timeout_seconds' => ['required', 'integer', 'between:1,120'],
            'failure_threshold' => ['required', 'integer', 'between:1,10'],
            'recovery_threshold' => ['required', 'integer', 'between:1,10'],
            'is_active' => ['boolean'],
            'verify_ssl' => ['boolean'],
            'follow_redirects' => ['boolean'],
            'headers' => ['nullable', 'array'], 'headers.*' => ['nullable', 'string', 'max:2048'],
            'auth_type' => ['nullable', Rule::in(['none', 'basic', 'bearer'])],
            'auth_username' => ['nullable', 'string', 'max:255'],
            'auth_password' => ['nullable', 'string', 'max:2048'],
            'post_body' => ['nullable', 'array'],
            'max_response_time_ms' => ['nullable', 'integer', 'between:1,60000'],
            'expected_body' => ['nullable', 'string', 'max:10000'],
            'expected_body_regex' => ['nullable', 'string', 'max:10000'],
            'sla_percentage' => ['nullable', 'numeric', 'between:0,100'],
            'notification_channels' => ['array'],
            'notification_channels.*' => ['integer', Rule::exists('notification_channels', 'id')],
            'regions' => ['array', 'max:10'],
            'regions.*' => ['string', 'max:20', 'regex:/^[a-z0-9-]+$/'],
            'tags' => ['array', 'max:10'],
            'tags.*' => ['string', 'max:30', 'regex:/^[\p{L}\p{N}_-]+$/u'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $rawTags = $this->input('tags', []);
        $tagList = is_string($rawTags) ? explode(',', $rawTags) : (is_array($rawTags) ? $rawTags : []);

        $normalizedTags = collect($tagList)
            ->map(fn (mixed $tag): string => mb_strtolower(trim(ltrim(trim((string) $tag), '#'))))
            ->filter(fn (string $tag): bool => $tag !== '')
            ->unique()
            ->values()
            ->all();

        $this->merge(['tags' => $normalizedTags]);

        $rawRegions = $this->input('regions', []);
        $regionList = is_string($rawRegions) ? explode(',', $rawRegions) : (is_array($rawRegions) ? $rawRegions : []);

        $this->merge([
            'regions' => collect($regionList)
                ->map(fn (mixed $code): string => strtolower(trim((string) $code)))
                ->filter(fn (string $code): bool => $code !== '')
                ->unique()
                ->values()
                ->all(),
        ]);

        $type = MonitorType::tryFrom((string) $this->input('type', MonitorType::Http->value))
            ?? MonitorType::Http;
        $usesHttp = $type->usesHttp();

        foreach (['is_active', 'verify_ssl', 'follow_redirects', 'keyword_case_sensitive'] as $field) {
            $this->merge([$field => $this->boolean($field)]);
        }

        $this->merge([
            'ssl_expiry_threshold_days' => $type === MonitorType::Ssl
                ? $this->input('ssl_expiry_threshold_days', 14)
                : 14,
            'heartbeat_grace_seconds' => $type === MonitorType::Heartbeat
                ? $this->input('heartbeat_grace_seconds', 300)
                : 300,
            'dns_record_type' => $this->input('dns_record_type', 'A'),
            'docker_expected_status' => $this->input('docker_expected_status', 'running'),
            'domain_expiry_threshold_days' => $this->input('domain_expiry_threshold_days', 30),
        ]);

        $rawExpectedHeaders = $this->input('expected_response_headers');
        $parsedHeaders = [];

        if (is_string($rawExpectedHeaders)) {
            foreach (preg_split('/\r\n|\r|\n/', $rawExpectedHeaders) ?: [] as $line) {
                $separator = strpos($line, ':');
                if ($separator === false) {
                    continue;
                }
                $name = trim(substr($line, 0, $separator));
                if ($name !== '') {
                    $parsedHeaders[] = ['name' => $name, 'value' => trim(substr($line, $separator + 1))];
                }
            }
        } elseif (is_array($rawExpectedHeaders)) {
            $parsedHeaders = $rawExpectedHeaders;
        }

        $this->merge(['expected_response_headers' => $parsedHeaders]);

        if ($usesHttp) {
            $this->merge([
                'auth_type' => $this->input('auth_type', 'none'),
                'auth_username' => $this->input('auth_username'),
                'auth_password' => $this->input('auth_password'),
                'headers' => $this->input('headers', []),
                'post_body' => $this->input('post_body'),
                'max_response_time_ms' => $this->input('max_response_time_ms'),
                'expected_body' => $this->input('expected_body'),
                'expected_body_regex' => $this->input('expected_body_regex'),
                'sla_percentage' => $this->input('sla_percentage'),
            ]);
        }

        if ($type === MonitorType::Heartbeat) {
            $this->merge([
                'url' => '',
                'method' => 'GET',
                'expected_status_code' => 200,
                'keyword' => null,
                'port' => null,
                'verify_ssl' => false,
                'follow_redirects' => false,
            ]);
        }

        if ($type === MonitorType::Port) {
            $this->merge([
                'method' => 'GET',
                'expected_status_code' => 200,
                'keyword' => null,
                'follow_redirects' => false,
            ]);
        }

        if ($type === MonitorType::Ssl) {
            $this->merge([
                'method' => 'GET',
                'expected_status_code' => 200,
                'keyword' => null,
                'follow_redirects' => false,
            ]);
        }

        if ($type !== MonitorType::Keyword) {
            $this->merge(['keyword' => null]);
        }
    }
}
