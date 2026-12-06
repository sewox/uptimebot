<?php

namespace App\Monitoring;

use App\Enums\MonitorType;
use App\Models\Monitor;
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
            MonitorType::Heartbeat => CheckResult::down(
                'configuration',
                'Heartbeat monitörleri pasif kontrol yerine ping bekler.',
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
                errorMessage: sprintf(
                    'Beklenen HTTP %d, alınan HTTP %d.',
                    $monitor->expected_status_code,
                    $statusCode,
                ),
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
                    errorMessage: sprintf('Anahtar kelime bulunamadı: "%s".', $keyword),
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
                        errorMessage: sprintf('Beklenen HTTP body deseni bulunamadı: %s.', $pattern),
                        statusCode: $statusCode,
                        responseTimeMs: $responseTime,
                    );
                }
            } elseif ($monitor->expected_body !== null && $monitor->expected_body !== '') {
                if (mb_stripos($response->body(), $monitor->expected_body) === false) {
                    return CheckResult::down(
                        cause: 'expected_body_missing',
                        errorMessage: sprintf('Beklenen HTTP body bulunamadı: "%s".', $monitor->expected_body),
                        statusCode: $statusCode,
                        responseTimeMs: $responseTime,
                    );
                }
            }
        }

        if ($monitor->max_response_time_ms !== null && $responseTime > (int) $monitor->max_response_time_ms) {
            return CheckResult::down(
                cause: 'response_time_threshold',
                errorMessage: sprintf(
                    'Yanıt süresi eşiği aşıldı: %d ms (sınırlı: %d ms).',
                    $responseTime,
                    (int) $monitor->max_response_time_ms,
                ),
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
            return CheckResult::down('configuration', 'Port tanımlanmamış.');
        }

        $startedAt = hrtime(true);
        $errorNumber = 0;
        $errorMessage = '';

        $connection = @fsockopen($host, $port, $errorNumber, $errorMessage, $monitor->timeout_seconds);
        $responseTime = $this->elapsedMs($startedAt);

        if ($connection === false) {
            return CheckResult::down(
                cause: 'connection',
                errorMessage: $this->cleanMessage($errorMessage) ?: 'TCP bağlantısı kurulamadı.',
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
            return CheckResult::down('configuration', 'SSL kontrolü için alan adı tanımlanmamış.');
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
                errorMessage: $this->cleanMessage($errorMessage) ?: 'TLS bağlantısı kurulamadı.',
                responseTimeMs: $responseTime,
            );
        }

        $parameters = stream_context_get_params($connection);
        fclose($connection);

        $certificate = $parameters['options']['ssl']['peer_certificate'] ?? null;

        if ($certificate === null) {
            return CheckResult::down(
                cause: 'ssl_certificate',
                errorMessage: 'Sunucu bir TLS sertifikası sunmadı.',
                responseTimeMs: $responseTime,
            );
        }

        $parsed = openssl_x509_parse($certificate);

        if ($parsed === false || ! isset($parsed['validTo_time_t'])) {
            return CheckResult::down(
                cause: 'ssl_certificate',
                errorMessage: 'TLS sertifikası okunamadı.',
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
                errorMessage: sprintf('SSL sertifikasının süresi %s tarihinde doldu.', $expiresAt->format('d.m.Y H:i')),
                responseTimeMs: $responseTime,
                sslExpiresAt: $expiresAt,
                sslIssuer: $issuer,
            );
        }

        if ($daysRemaining <= $threshold) {
            return CheckResult::down(
                cause: 'ssl_expiring',
                errorMessage: sprintf(
                    'SSL sertifikasının süresi %d gün içinde doluyor (%s).',
                    $daysRemaining,
                    $expiresAt->format('d.m.Y H:i'),
                ),
                responseTimeMs: $responseTime,
                sslExpiresAt: $expiresAt,
                sslIssuer: $issuer,
            );
        }

        return CheckResult::up(null, $responseTime, $expiresAt, $issuer);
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
