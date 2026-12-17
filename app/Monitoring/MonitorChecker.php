<?php

namespace App\Monitoring;

use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Support\DockerClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class MonitorChecker
{
    public function check(Monitor $monitor): CheckResult
    {
        return match ($monitor->type) {
            MonitorType::Http => $this->checkHttp($monitor, null),
            MonitorType::Keyword => $this->checkHttp($monitor, $monitor->keyword),
            MonitorType::Port => $this->checkPort($monitor),
            MonitorType::Ssl => $this->checkSsl($monitor),
            MonitorType::Dns => $this->checkDns($monitor),
            MonitorType::Domain => $this->checkDomain($monitor),
            MonitorType::Docker => $this->checkDocker($monitor),
            MonitorType::Heartbeat => CheckResult::down(
                'configuration',
                __('Heartbeat monitörleri pasif kontrol yerine ping bekler.'),
            ),
        };
    }

    private function checkHttp(Monitor $monitor, ?string $keyword): CheckResult
    {
        $startedAt = hrtime(true);

        $headers = [
            'User-Agent' => 'UptimeBot/1.0 (+'.config('app.url').')',
            'Accept' => '*/*',
        ];

        foreach ((array) $monitor->headers as $name => $value) {
            $headers[(string) $name] = (string) $value;
        }

        $request = Http::timeout($monitor->timeout_seconds)
            ->connectTimeout(min(10, $monitor->timeout_seconds))
            ->withOptions([
                'verify' => $monitor->verify_ssl,
                'allow_redirects' => $monitor->follow_redirects
                    ? ['max' => 5, 'strict' => false, 'referer' => false, 'protocols' => ['http', 'https']]
                    : false,
            ])
            ->withHeaders($headers);

        if ($monitor->auth_type === 'basic') {
            $request->withBasicAuth(
                (string) ($monitor->auth_username ?? ''),
                (string) ($monitor->auth_password ?? ''),
            );
        } elseif ($monitor->auth_type === 'bearer') {
            $request->withToken((string) ($monitor->auth_password ?? ''));
        }

        $options = [];

        if ($monitor->post_body !== null) {
            $options['json'] = $monitor->post_body;
        }

        try {
            $response = $request->send((string) ($monitor->method ?? 'GET'), $monitor->url, $options);
        } catch (ConnectionException $exception) {
            return CheckResult::down(
                cause: 'connection',
                errorMessage: $this->cleanMessage($exception->getMessage()),
                responseTimeMs: $this->elapsedMs($startedAt),
            );
        } catch (Throwable $exception) {
            return CheckResult::down(
                cause: 'request_error',
                errorMessage: $this->cleanMessage($exception->getMessage()),
                responseTimeMs: $this->elapsedMs($startedAt),
            );
        }

        $responseTime = $this->elapsedMs($startedAt);
        $statusCode = $response->status();

        if ($statusCode !== $monitor->expected_status_code) {
            return CheckResult::down(
                cause: 'status_code',
                errorMessage: __('Beklenen HTTP :expected, alınan HTTP :actual.', [
                    'expected' => $monitor->expected_status_code,
                    'actual' => $statusCode,
                ]),
                statusCode: $statusCode,
                responseTimeMs: $responseTime,
            );
        }

        if ($keyword !== null && $keyword !== '') {
            $body = $response->body();
            $found = $monitor->keyword_case_sensitive
                ? str_contains($body, $keyword)
                : mb_stripos($body, $keyword) !== false;

            if (! $found) {
                return CheckResult::down(
                    cause: 'keyword_missing',
                    errorMessage: __('Anahtar kelime bulunamadı: ":keyword".', ['keyword' => $keyword]),
                    statusCode: $statusCode,
                    responseTimeMs: $responseTime,
                );
            }
        }

        if ($monitor->type === MonitorType::Http) {
            if ($monitor->expected_body_regex !== null && $monitor->expected_body_regex !== '') {
                $pattern = '/'.trim($monitor->expected_body_regex, '/').'/';

                if (preg_match($pattern, $response->body()) !== 1) {
                    return CheckResult::down(
                        cause: 'expected_body_regex_missing',
                        errorMessage: __('Beklenen HTTP body deseni bulunamadı: :pattern.', ['pattern' => $pattern]),
                        statusCode: $statusCode,
                        responseTimeMs: $responseTime,
                    );
                }
            } elseif ($monitor->expected_body !== null && $monitor->expected_body !== '') {
                if (mb_stripos($response->body(), $monitor->expected_body) === false) {
                    return CheckResult::down(
                        cause: 'expected_body_missing',
                        errorMessage: __('Beklenen HTTP body bulunamadı: ":expected".', ['expected' => $monitor->expected_body]),
                        statusCode: $statusCode,
                        responseTimeMs: $responseTime,
                    );
                }
            }
        }

        foreach ((array) ($monitor->expected_response_headers ?? []) as $expectedHeader) {
            $headerName = (string) ($expectedHeader['name'] ?? '');
            $headerValue = (string) ($expectedHeader['value'] ?? '');

            if ($headerName === '') {
                continue;
            }

            $actual = $response->header($headerName);

            if ($actual === null || ($headerValue !== '' && ! str_contains((string) $actual, $headerValue))) {
                return CheckResult::down(
                    cause: 'response_header_mismatch',
                    errorMessage: __('Yanıt başlığı beklenenden farklı: :header.', ['header' => $headerName]),
                    statusCode: $statusCode,
                    responseTimeMs: $responseTime,
                );
            }
        }

        if ($monitor->json_path !== null && $monitor->json_path !== '') {
            $decoded = json_decode($response->body(), true);
            $current = $decoded;
            $found = is_array($decoded);

            foreach (explode('.', (string) $monitor->json_path) as $segment) {
                if (is_array($current) && array_key_exists($segment, $current)) {
                    $current = $current[$segment];
                } elseif (is_array($current) && ctype_digit($segment) && array_key_exists((int) $segment, $current)) {
                    $current = $current[(int) $segment];
                } else {
                    $found = false;
                    break;
                }
            }

            if (! $found) {
                return CheckResult::down(
                    cause: 'json_path_missing',
                    errorMessage: __('JSON yolu bulunamadı: :path.', ['path' => $monitor->json_path]),
                    statusCode: $statusCode,
                    responseTimeMs: $responseTime,
                );
            }

            $expected = (string) ($monitor->json_expected ?? '');
            $matches = is_bool($current)
                ? $expected === ($current ? 'true' : 'false')
                : (is_numeric($current) && is_numeric($expected)
                    ? (float) $current === (float) $expected
                    : (string) ($current ?? '') === $expected);

            if (! $matches) {
                return CheckResult::down(
                    cause: 'json_value_mismatch',
                    errorMessage: __('JSON değeri beklenenden farklı: :path.', ['path' => $monitor->json_path]),
                    statusCode: $statusCode,
                    responseTimeMs: $responseTime,
                );
            }
        }

        if ($monitor->max_response_time_ms !== null && $responseTime > (int) $monitor->max_response_time_ms) {
            return CheckResult::down(
                cause: 'response_time_threshold',
                errorMessage: __('Yanıt süresi eşiği aşıldı: :response ms (sınırlı: :limit ms).', [
                    'response' => $responseTime,
                    'limit' => (int) $monitor->max_response_time_ms,
                ]),
                statusCode: $statusCode,
                responseTimeMs: $responseTime,
            );
        }

        return CheckResult::up($statusCode, $responseTime);
    }

    private function checkPort(Monitor $monitor): CheckResult
    {
        $host = parse_url($monitor->url, PHP_URL_HOST) ?: $monitor->url;
        $host = trim($host, '[]');
        $port = $monitor->port;

        if ($port === null) {
            return CheckResult::down('configuration', __('Port tanımlanmamış.'));
        }

        $startedAt = hrtime(true);
        $errorNumber = 0;
        $errorMessage = '';

        $connection = @fsockopen($host, $port, $errorNumber, $errorMessage, $monitor->timeout_seconds);
        $responseTime = $this->elapsedMs($startedAt);

        if ($connection === false) {
            return CheckResult::down(
                cause: 'connection',
                errorMessage: $this->cleanMessage($errorMessage) ?: __('TCP bağlantısı kurulamadı.'),
                responseTimeMs: $responseTime,
            );
        }

        fclose($connection);

        return CheckResult::up(null, $responseTime);
    }

    private function checkSsl(Monitor $monitor): CheckResult
    {
        $host = $this->sslHost($monitor);
        $port = $monitor->port ?: 443;

        if ($host === '') {
            return CheckResult::down('configuration', __('SSL kontrolü için alan adı tanımlanmamış.'));
        }

        $startedAt = hrtime(true);
        $errorNumber = 0;
        $errorMessage = '';

        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => $monitor->verify_ssl,
                'verify_peer_name' => $monitor->verify_ssl,
                'peer_name' => $host,
                'SNI_enabled' => true,
            ],
        ]);

        $connection = @stream_socket_client(
            "ssl://{$host}:{$port}",
            $errorNumber,
            $errorMessage,
            $monitor->timeout_seconds,
            STREAM_CLIENT_CONNECT,
            $context,
        );
        $responseTime = $this->elapsedMs($startedAt);

        if ($connection === false) {
            return CheckResult::down(
                cause: 'ssl_connection',
                errorMessage: $this->cleanMessage($errorMessage) ?: __('TLS bağlantısı kurulamadı.'),
                responseTimeMs: $responseTime,
            );
        }

        $parameters = stream_context_get_params($connection);
        fclose($connection);

        $certificate = $parameters['options']['ssl']['peer_certificate'] ?? null;

        if ($certificate === null) {
            return CheckResult::down(
                cause: 'ssl_certificate',
                errorMessage: __('Sunucu bir TLS sertifikası sunmadı.'),
                responseTimeMs: $responseTime,
            );
        }

        $parsed = openssl_x509_parse($certificate);

        if ($parsed === false || ! isset($parsed['validTo_time_t'])) {
            return CheckResult::down(
                cause: 'ssl_certificate',
                errorMessage: __('TLS sertifikası okunamadı.'),
                responseTimeMs: $responseTime,
            );
        }

        $expiresAt = CarbonImmutable::createFromTimestampUTC((int) $parsed['validTo_time_t'])
            ->setTimezone(config('app.timezone'));
        $issuer = (string) ($parsed['issuer']['O'] ?? $parsed['issuer']['CN'] ?? 'Bilinmeyen');
        $daysRemaining = (int) floor(($parsed['validTo_time_t'] - now()->timestamp) / 86400);
        $threshold = (int) $monitor->ssl_expiry_threshold_days;

        if ($daysRemaining < 0) {
            return CheckResult::down(
                cause: 'ssl_expired',
                errorMessage: __('SSL sertifikasının süresi :date tarihinde doldu.', ['date' => $expiresAt->format('d.m.Y H:i')]),
                responseTimeMs: $responseTime,
                sslExpiresAt: $expiresAt,
                sslIssuer: $issuer,
            );
        }

        if ($daysRemaining <= $threshold) {
            return CheckResult::down(
                cause: 'ssl_expiring',
                errorMessage: __('SSL sertifikasının süresi :days gün içinde doluyor (:date).', [
                    'days' => $daysRemaining,
                    'date' => $expiresAt->format('d.m.Y H:i'),
                ]),
                responseTimeMs: $responseTime,
                sslExpiresAt: $expiresAt,
                sslIssuer: $issuer,
            );
        }

        return CheckResult::up(null, $responseTime, $expiresAt, $issuer);
    }

    private function checkDocker(Monitor $monitor): CheckResult
    {
        $startedAt = hrtime(true);
        $container = trim((string) ($monitor->docker_container ?? ''));

        if ($container === '') {
            return CheckResult::down('configuration', __('Docker container adı tanımlanmamış.'));
        }

        try {
            $inspected = $this->dockerInspect($monitor->docker_endpoint, $container);
        } catch (Throwable $exception) {
            return CheckResult::down(
                cause: 'docker_connection',
                errorMessage: $this->cleanMessage($exception->getMessage()),
                responseTimeMs: $this->elapsedMs($startedAt),
            );
        }

        $responseTime = $this->elapsedMs($startedAt);

        if ($inspected === null) {
            return CheckResult::down(
                cause: 'docker_container_missing',
                errorMessage: __('Docker containerı bulunamadı: :container.', ['container' => $container]),
                responseTimeMs: $responseTime,
            );
        }

        $state = (string) ($inspected['State']['Status'] ?? '');
        $health = $inspected['State']['Health']['Status'] ?? null;
        $expected = (string) ($monitor->docker_expected_status ?: 'running');

        if ($health === 'unhealthy') {
            return CheckResult::down(
                cause: 'docker_unhealthy',
                errorMessage: __('Docker containerı sağlıksız: :container.', ['container' => $container]),
                responseTimeMs: $responseTime,
            );
        }

        if ($expected !== 'any' && $state !== $expected) {
            return CheckResult::down(
                cause: 'docker_status_mismatch',
                errorMessage: __('Docker containerı beklenenden farklı durumda: :container (:actual).', [
                    'container' => $container,
                    'actual' => $state !== '' ? $state : '?',
                ]),
                responseTimeMs: $responseTime,
            );
        }

        return CheckResult::up(null, $responseTime);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function dockerInspect(?string $endpoint, string $container): ?array
    {
        return (new DockerClient($endpoint, 10))->inspect($container);
    }

    private function checkDns(Monitor $monitor): CheckResult
    {
        $startedAt = hrtime(true);
        $host = $this->sslHost($monitor);
        $type = strtoupper((string) ($monitor->dns_record_type ?: 'A'));

        if ($host === '') {
            return CheckResult::down('configuration', __('DNS kontrolü için alan adı tanımlanmamış.'));
        }

        $values = $this->dnsValues($host, $type);
        $responseTime = $this->elapsedMs($startedAt);

        if ($values === []) {
            return CheckResult::down(
                cause: 'dns_missing',
                errorMessage: __('DNS kaydı bulunamadı: :type :host.', ['type' => $type, 'host' => $host]),
                responseTimeMs: $responseTime,
            );
        }

        $expected = (string) ($monitor->expected_dns_value ?? '');

        if ($expected !== '') {
            $matched = collect($values)->contains(
                fn (string $value): bool => mb_stripos($value, $expected) !== false,
            );

            if (! $matched) {
                return CheckResult::down(
                    cause: 'dns_value_mismatch',
                    errorMessage: __('DNS kaydında beklenen değer yok: :expected.', ['expected' => $expected]),
                    responseTimeMs: $responseTime,
                );
            }
        }

        return CheckResult::up(null, $responseTime);
    }

    /**
     * @return array<int, string>
     */
    protected function dnsValues(string $host, string $type): array
    {
        $typeConstant = match (strtoupper($type)) {
            'AAAA' => DNS_AAAA,
            'CNAME' => DNS_CNAME,
            'MX' => DNS_MX,
            'TXT' => DNS_TXT,
            'NS' => DNS_NS,
            default => DNS_A,
        };

        $records = @dns_get_record($host, $typeConstant);

        if ($records === false) {
            return [];
        }

        return collect($records)
            ->map(fn (array $record): string => match ($type) {
                'A' => (string) ($record['ip'] ?? ''),
                'AAAA' => (string) ($record['ipv6'] ?? ''),
                'CNAME', 'NS' => rtrim((string) ($record['target'] ?? ''), '.'),
                'MX' => rtrim((string) ($record['target'] ?? ''), '.'),
                'TXT' => is_array($record['txt'] ?? null) ? implode('', $record['txt']) : (string) ($record['txt'] ?? ''),
                default => implode(' ', array_filter(array_map(
                    fn (mixed $value): string => is_string($value) ? $value : '',
                    $record,
                ))),
            })
            ->filter(fn (string $value): bool => $value !== '')
            ->values()
            ->all();
    }

    private function checkDomain(Monitor $monitor): CheckResult
    {
        $startedAt = hrtime(true);
        $host = $this->sslHost($monitor);

        if ($host === '') {
            return CheckResult::down('configuration', __('Alan adı süresi kontrolü için alan adı tanımlanmamış.'));
        }

        try {
            $response = Http::timeout($monitor->timeout_seconds)
                ->acceptJson()
                ->get('https://rdap.org/domain/'.rawurlencode($host));
        } catch (Throwable $exception) {
            return CheckResult::down(
                cause: 'domain_lookup_failed',
                errorMessage: $this->cleanMessage($exception->getMessage()),
                responseTimeMs: $this->elapsedMs($startedAt),
            );
        }

        $responseTime = $this->elapsedMs($startedAt);

        if ($response->failed()) {
            return CheckResult::down(
                cause: 'domain_lookup_failed',
                errorMessage: __('Alan adı sorgulanamadı: HTTP :status.', ['status' => $response->status()]),
                responseTimeMs: $responseTime,
            );
        }

        $expiresAt = null;

        foreach ((array) $response->json('events', []) as $event) {
            if (($event['eventAction'] ?? null) === 'expiration' && ! empty($event['eventDate'])) {
                $expiresAt = CarbonImmutable::parse((string) $event['eventDate'])->setTimezone(config('app.timezone'));
                break;
            }
        }

        if ($expiresAt === null) {
            return CheckResult::down(
                cause: 'domain_expiry_missing',
                errorMessage: __('Alan adı bitiş tarihi bulunamadı.'),
                responseTimeMs: $responseTime,
            );
        }

        $daysRemaining = (int) floor(($expiresAt->timestamp - now()->timestamp) / 86400);
        $threshold = (int) $monitor->domain_expiry_threshold_days;

        if ($daysRemaining < 0) {
            return CheckResult::down(
                cause: 'domain_expired',
                errorMessage: __('Alan adının süresi :date tarihinde doldu.', ['date' => $expiresAt->format('d.m.Y H:i')]),
                responseTimeMs: $responseTime,
                domainExpiresAt: $expiresAt,
            );
        }

        if ($daysRemaining <= $threshold) {
            return CheckResult::down(
                cause: 'domain_expiring',
                errorMessage: __('Alan adının süresi :days gün içinde doluyor (:date).', [
                    'days' => $daysRemaining,
                    'date' => $expiresAt->format('d.m.Y H:i'),
                ]),
                responseTimeMs: $responseTime,
                domainExpiresAt: $expiresAt,
            );
        }

        return CheckResult::up(null, $responseTime, domainExpiresAt: $expiresAt);
    }

    private function sslHost(Monitor $monitor): string
    {
        $url = trim($monitor->url);

        if (! str_contains($url, '://')) {
            $url = 'ssl://'.$url;
        }

        $host = parse_url($url, PHP_URL_HOST) ?: $url;

        return trim($host, '[]');
    }

    private function elapsedMs(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }

    private function cleanMessage(string $message): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $message) ?? $message);

        return mb_substr($message, 0, 500);
    }
}
