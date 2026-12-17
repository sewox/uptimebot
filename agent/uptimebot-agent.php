#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * UptimeBot probe agent — standalone single-file checker.
 *
 * Usage:
 *   php uptimebot-agent.php --url=https://status.example.com --token=AGENT_TOKEN [--once] [--interval=10]
 *
 * Env fallbacks: UPTIMEBOT_URL, AGENT_TOKEN. Requires PHP >= 8.1 with
 * OpenSSL. The agent polls GET /api/v1/agent/checks for monitors assigned to
 * its regions, runs them from its own network and POSTs results to
 * /api/v1/agent/results. Keep check semantics in sync with
 * app/Monitoring/MonitorChecker.php.
 */
$options = getopt('', ['url:', 'token:', 'once', 'interval::']);

$baseUrl = rtrim((string) ($options['url'] ?? getenv('UPTIMEBOT_URL') ?: ''), '/');
$token = (string) ($options['token'] ?? getenv('AGENT_TOKEN') ?: '');
$once = array_key_exists('once', $options);
$tickSeconds = max(2, (int) ($options['interval'] ?? 10));

if ($baseUrl === '' || $token === '') {
    fwrite(STDERR, "Usage: php uptimebot-agent.php --url=https://status.example.com --token=AGENT_TOKEN [--once]\n");
    exit(2);
}

function apiRequest(string $method, string $path, ?array $body = null): array
{
    global $baseUrl, $token;

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'timeout' => 15,
            'ignore_errors' => true,
            'header' => "Authorization: Bearer {$token}\r\nAccept: application/json\r\n"
                .($body !== null ? "Content-Type: application/json\r\n" : ''),
            'content' => $body !== null ? json_encode($body) : '',
        ],
        'ssl' => ['verify_peer' => true],
    ]);

    $raw = @file_get_contents($baseUrl.$path, false, $context);

    if ($raw === false) {
        throw new RuntimeException('API request failed: '.$method.' '.$path);
    }

    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : [];
}

function elapsedMs(float $startedAt): int
{
    return (int) round((hrtime(true) - $startedAt) / 1_000_000);
}

function downResult(string $cause, string $message, float $startedAt, ?int $statusCode = null, array $extra = []): array
{
    return array_merge([
        'status' => 'down',
        'cause' => $cause,
        'error_message' => $message,
        'status_code' => $statusCode,
        'response_time_ms' => elapsedMs($startedAt),
    ], $extra);
}

function upResult(float $startedAt, ?int $statusCode = null, array $extra = []): array
{
    return array_merge([
        'status' => 'up',
        'cause' => null,
        'error_message' => null,
        'status_code' => $statusCode,
        'response_time_ms' => elapsedMs($startedAt),
    ], $extra);
}

function hostOf(string $url): string
{
    $host = parse_url(str_contains($url, '://') ? $url : 'https://'.$url, PHP_URL_HOST) ?: $url;

    return trim($host, '[]');
}

function checkHttp(array $check): array
{
    $startedAt = hrtime(true);
    $headers = ['User-Agent: UptimeBot-Agent/1.0'];

    foreach ((array) ($check['headers'] ?? []) as $name => $value) {
        $headers[] = $name.': '.$value;
    }

    if (($check['auth_type'] ?? null) === 'basic') {
        $headers[] = 'Authorization: Basic '.base64_encode(($check['auth_username'] ?? '').':'.($check['auth_password'] ?? ''));
    } elseif (($check['auth_type'] ?? null) === 'bearer') {
        $headers[] = 'Authorization: Bearer '.($check['auth_password'] ?? '');
    }

    $body = null;

    if (! empty($check['post_body']) && is_array($check['post_body'])) {
        $body = json_encode($check['post_body']);
        $headers[] = 'Content-Type: application/json';
    }

    $context = stream_context_create([
        'http' => [
            'method' => strtoupper((string) ($check['method'] ?? 'GET')),
            'timeout' => (int) ($check['timeout_seconds'] ?? 10),
            'ignore_errors' => true,
            'follow_location' => (bool) ($check['follow_redirects'] ?? true),
            'max_redirects' => 5,
            'header' => implode("\r\n", $headers)."\r\n",
            'content' => $body ?? '',
        ],
        'ssl' => [
            'verify_peer' => (bool) ($check['verify_ssl'] ?? true),
            'verify_peer_name' => (bool) ($check['verify_ssl'] ?? true),
        ],
    ]);

    $responseBody = @file_get_contents((string) $check['url'], false, $context);

    if ($responseBody === false) {
        return downResult('connection', 'Connection failed.', $startedAt);
    }

    $statusCode = 0;
    $responseHeaders = [];

    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $line, $m)) {
            $statusCode = (int) $m[1];
        } elseif (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $responseHeaders[strtolower(trim($name))] = trim($value);
        }
    }

    if ($statusCode !== (int) ($check['expected_status_code'] ?? 200)) {
        return downResult('status_code', "Expected HTTP {$check['expected_status_code']}, received HTTP {$statusCode}.", $startedAt, $statusCode);
    }

    $keyword = $check['keyword'] ?? null;

    if (($check['type'] ?? null) === 'keyword' && is_string($keyword) && $keyword !== '') {
        $found = ! empty($check['keyword_case_sensitive'])
            ? str_contains($responseBody, $keyword)
            : mb_stripos($responseBody, $keyword) !== false;

        if (! $found) {
            return downResult('keyword_missing', 'Keyword not found: "'.$keyword.'".', $startedAt, $statusCode);
        }
    }

    if (($check['type'] ?? null) === 'http') {
        $regex = $check['expected_body_regex'] ?? null;

        if (is_string($regex) && $regex !== '' && preg_match('/'.trim($regex, '/').'/', $responseBody) !== 1) {
            return downResult('expected_body_regex_missing', 'Expected HTTP body pattern not found: /'.trim($regex, '/').'/.', $startedAt, $statusCode);
        }

        $expectedBody = $check['expected_body'] ?? null;

        if (is_string($expectedBody) && $expectedBody !== '' && mb_stripos($responseBody, $expectedBody) === false) {
            return downResult('expected_body_missing', 'Expected HTTP body not found: "'.$expectedBody.'".', $startedAt, $statusCode);
        }
    }

    foreach ((array) ($check['expected_response_headers'] ?? []) as $expected) {
        $name = strtolower((string) ($expected['name'] ?? ''));
        $value = (string) ($expected['value'] ?? '');

        if ($name === '') {
            continue;
        }

        if (! isset($responseHeaders[$name]) || ($value !== '' && ! str_contains($responseHeaders[$name], $value))) {
            return downResult('response_header_mismatch', 'Unexpected response header: '.$name.'.', $startedAt, $statusCode);
        }
    }

    $jsonPath = $check['json_path'] ?? null;

    if (is_string($jsonPath) && $jsonPath !== '') {
        $current = json_decode($responseBody, true);
        $found = is_array($current);

        foreach (explode('.', $jsonPath) as $segment) {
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
            return downResult('json_path_missing', 'JSON path not found: '.$jsonPath.'.', $startedAt, $statusCode);
        }

        $expected = (string) ($check['json_expected'] ?? '');
        $matches = is_bool($current)
            ? $expected === ($current ? 'true' : 'false')
            : (is_numeric($current) && is_numeric($expected) ? (float) $current === (float) $expected : (string) ($current ?? '') === $expected);

        if (! $matches) {
            return downResult('json_value_mismatch', 'Unexpected JSON value at: '.$jsonPath.'.', $startedAt, $statusCode);
        }
    }

    $responseTime = elapsedMs($startedAt);

    if (! empty($check['max_response_time_ms']) && $responseTime > (int) $check['max_response_time_ms']) {
        return downResult('response_time_threshold', "Response time threshold exceeded: {$responseTime} ms (limit: {$check['max_response_time_ms']} ms).", $startedAt, $statusCode);
    }

    return upResult($startedAt, $statusCode);
}

function checkPort(array $check): array
{
    $startedAt = hrtime(true);
    $host = hostOf((string) $check['url']);
    $connection = @fsockopen($host, (int) $check['port'], $errno, $errstr, (int) ($check['timeout_seconds'] ?? 10));

    if ($connection === false) {
        return downResult('connection', trim($errstr) ?: 'TCP connection failed.', $startedAt);
    }

    fclose($connection);

    return upResult($startedAt);
}

function checkSsl(array $check): array
{
    $startedAt = hrtime(true);
    $host = hostOf((string) $check['url']);
    $port = (int) ($check['port'] ?? 443);
    $verify = (bool) ($check['verify_ssl'] ?? true);

    $context = stream_context_create(['ssl' => [
        'capture_peer_cert' => true,
        'verify_peer' => $verify,
        'verify_peer_name' => $verify,
        'peer_name' => $host,
        'SNI_enabled' => true,
    ]]);

    $connection = @stream_socket_client("ssl://{$host}:{$port}", $errno, $errstr, (int) ($check['timeout_seconds'] ?? 10), STREAM_CLIENT_CONNECT, $context);

    if ($connection === false) {
        return downResult('ssl_connection', trim($errstr) ?: 'TLS connection failed.', $startedAt);
    }

    $params = stream_context_get_params($connection);
    fclose($connection);
    $certificate = $params['options']['ssl']['peer_certificate'] ?? null;

    if ($certificate === null) {
        return downResult('ssl_certificate', 'The server did not present a TLS certificate.', $startedAt);
    }

    $parsed = openssl_x509_parse($certificate);

    if ($parsed === false || ! isset($parsed['validTo_time_t'])) {
        return downResult('ssl_certificate', 'Could not read the TLS certificate.', $startedAt);
    }

    $expiresAt = gmdate('Y-m-d\TH:i:s\Z', (int) $parsed['validTo_time_t']);
    $issuer = (string) ($parsed['issuer']['O'] ?? $parsed['issuer']['CN'] ?? 'Unknown');
    $daysRemaining = (int) floor(((int) $parsed['validTo_time_t'] - time()) / 86400);

    if ($daysRemaining < 0) {
        return downResult('ssl_expired', 'The SSL certificate expired on '.gmdate('d.m.Y H:i', (int) $parsed['validTo_time_t']).'.', $startedAt, null, [
            'ssl_expires_at' => $expiresAt,
            'ssl_issuer' => $issuer,
        ]);
    }

    if ($daysRemaining <= (int) ($check['ssl_expiry_threshold_days'] ?? 14)) {
        return downResult('ssl_expiring', "The SSL certificate expires within {$daysRemaining} days.", $startedAt, null, [
            'ssl_expires_at' => $expiresAt,
            'ssl_issuer' => $issuer,
        ]);
    }

    return upResult($startedAt, null, ['ssl_expires_at' => $expiresAt, 'ssl_issuer' => $issuer]);
}

function checkDns(array $check): array
{
    $startedAt = hrtime(true);
    $host = hostOf((string) $check['url']);
    $type = strtoupper((string) ($check['dns_record_type'] ?? 'A'));
    $constant = match ($type) {
        'AAAA' => DNS_AAAA,
        'CNAME' => DNS_CNAME,
        'MX' => DNS_MX,
        'TXT' => DNS_TXT,
        'NS' => DNS_NS,
        default => DNS_A,
    };

    $records = @dns_get_record($host, $constant) ?: [];
    $values = [];

    foreach ($records as $record) {
        $values[] = match ($type) {
            'A' => (string) ($record['ip'] ?? ''),
            'AAAA' => (string) ($record['ipv6'] ?? ''),
            'TXT' => is_array($record['txt'] ?? null) ? implode('', $record['txt']) : (string) ($record['txt'] ?? ''),
            default => rtrim((string) ($record['target'] ?? ''), '.'),
        };
    }

    $values = array_values(array_filter($values));

    if ($values === []) {
        return downResult('dns_missing', "DNS record not found: {$type} {$host}.", $startedAt);
    }

    $expected = (string) ($check['expected_dns_value'] ?? '');

    if ($expected !== '') {
        $matched = false;

        foreach ($values as $value) {
            if (mb_stripos($value, $expected) !== false) {
                $matched = true;
                break;
            }
        }

        if (! $matched) {
            return downResult('dns_value_mismatch', 'Expected DNS value not found: '.$expected.'.', $startedAt);
        }
    }

    return upResult($startedAt);
}

function checkDomain(array $check): array
{
    $startedAt = hrtime(true);
    $host = hostOf((string) $check['url']);
    $raw = @file_get_contents('https://rdap.org/domain/'.rawurlencode($host));

    if ($raw === false) {
        return downResult('domain_lookup_failed', 'Could not look up the domain.', $startedAt);
    }

    $data = json_decode($raw, true);
    $expiresAt = null;

    foreach ((array) ($data['events'] ?? []) as $event) {
        if (($event['eventAction'] ?? null) === 'expiration' && ! empty($event['eventDate'])) {
            $expiresAt = (string) $event['eventDate'];
            break;
        }
    }

    if ($expiresAt === null) {
        return downResult('domain_expiry_missing', 'Domain expiration date not found.', $startedAt);
    }

    $timestamp = strtotime($expiresAt);
    $daysRemaining = (int) floor(($timestamp - time()) / 86400);

    if ($daysRemaining < 0) {
        return downResult('domain_expired', 'The domain expired on '.date('d.m.Y H:i', $timestamp).'.', $startedAt, null, [
            'domain_expires_at' => $expiresAt,
        ]);
    }

    if ($daysRemaining <= (int) ($check['domain_expiry_threshold_days'] ?? 30)) {
        return downResult('domain_expiring', "The domain expires within {$daysRemaining} days.", $startedAt, null, [
            'domain_expires_at' => $expiresAt,
        ]);
    }

    return upResult($startedAt, null, ['domain_expires_at' => $expiresAt]);
}

function dockerApiGet(string $endpoint, string $path): ?array
{
    $parts = parse_url($endpoint);
    $scheme = strtolower((string) ($parts['scheme'] ?? 'unix'));
    $prefix = rtrim((string) ($parts['path'] ?? ''), '/');

    if ($scheme === 'unix') {
        $remote = 'unix://'.(($parts['path'] ?? '') ?: '/var/run/docker.sock');
        $hostHeader = 'localhost';
    } else {
        $host = (string) ($parts['host'] ?? 'localhost');
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 2376 : 2375));
        $remote = ($scheme === 'https' ? 'ssl' : 'tcp')."://{$host}:{$port}";
        $hostHeader = $host.':'.$port;
        $prefix = $scheme === 'unix' ? '' : $prefix;
    }

    $socket = @stream_socket_client($remote, $errno, $errstr, 10);

    if ($socket === false) {
        throw new RuntimeException('Docker connection failed: '.$errstr);
    }

    stream_set_timeout($socket, 10);
    fwrite($socket, "GET {$prefix}{$path} HTTP/1.1\r\nHost: {$hostHeader}\r\nAccept: application/json\r\nConnection: close\r\n\r\n");
    $raw = stream_get_contents($socket);
    fclose($socket);

    if ($raw === false || $raw === '') {
        throw new RuntimeException('Empty Docker response.');
    }

    $splitAt = strpos($raw, "\r\n\r\n");
    $head = substr($raw, 0, $splitAt === false ? 0 : $splitAt);
    $body = $splitAt === false ? $raw : substr($raw, $splitAt + 4);

    if (stripos($head, 'Transfer-Encoding: chunked') !== false) {
        $decoded = '';
        $offset = 0;

        while ($offset < strlen($body)) {
            $lineEnd = strpos($body, "\r\n", $offset);
            if ($lineEnd === false) {
                break;
            }
            $size = (int) hexdec(trim(substr($body, $offset, $lineEnd - $offset)));
            if ($size === 0) {
                break;
            }
            $decoded .= substr($body, $lineEnd + 2, $size);
            $offset = $lineEnd + 2 + $size + 2;
        }

        $body = $decoded;
    }

    preg_match('#^HTTP/\S+\s+(\d+)#', strtok($head, "\r\n") ?: '', $m);
    $status = (int) ($m[1] ?? 0);

    if ($status === 404) {
        return null;
    }

    if ($status >= 400) {
        throw new RuntimeException('Docker API '.$status.': '.trim($body));
    }

    $decoded = json_decode($body, true);

    return is_array($decoded) ? $decoded : [];
}

function checkDocker(array $check): array
{
    $startedAt = hrtime(true);
    $container = trim((string) ($check['docker_container'] ?? ''));

    if ($container === '') {
        return downResult('configuration', 'Docker container name is not defined.', $startedAt);
    }

    try {
        $inspected = dockerApiGet(
            (string) ($check['docker_endpoint'] ?: 'unix:///var/run/docker.sock'),
            '/containers/'.rawurlencode($container).'/json',
        );
    } catch (Throwable $exception) {
        return downResult('docker_connection', $exception->getMessage(), $startedAt);
    }

    if ($inspected === null) {
        return downResult('docker_container_missing', 'Docker container not found: '.$container.'.', $startedAt);
    }

    $state = (string) ($inspected['State']['Status'] ?? '');
    $health = $inspected['State']['Health']['Status'] ?? null;
    $expected = (string) ($check['docker_expected_status'] ?: 'running');

    if ($health === 'unhealthy') {
        return downResult('docker_unhealthy', 'Docker container is unhealthy: '.$container.'.', $startedAt);
    }

    if ($expected !== 'any' && $state !== $expected) {
        return downResult('docker_status_mismatch', 'Docker container state mismatch: '.$container.' ('.($state !== '' ? $state : '?').').', $startedAt);
    }

    return upResult($startedAt);
}

function runCheck(array $check): array
{
    return match ($check['type'] ?? 'http') {
        'port' => checkPort($check),
        'ssl' => checkSsl($check),
        'dns' => checkDns($check),
        'domain' => checkDomain($check),
        'docker' => checkDocker($check),
        default => checkHttp($check),
    };
}

$nextRun = [];

while (true) {
    try {
        $payload = apiRequest('GET', '/api/v1/agent/checks');
        $checks = $payload['checks'] ?? [];
        $now = time();
        $results = [];

        foreach ($checks as $check) {
            $monitorId = (int) $check['monitor_id'];

            if (($nextRun[$monitorId] ?? 0) > $now) {
                continue;
            }

            $interval = max(10, (int) ($check['interval_seconds'] ?? 300));
            $nextRun[$monitorId] = $now + $interval;

            try {
                $result = runCheck($check);
            } catch (Throwable $exception) {
                $result = downResult('agent_error', $exception->getMessage(), (float) (hrtime(true) - 1_000_000));
            }

            $results[] = array_merge([
                'monitor_id' => $monitorId,
                'region_code' => $check['region_code'] ?? null,
            ], $result);

            echo '['.date('H:i:s').'] '.$check['name'].' => '.$result['status'].' ('.$result['response_time_ms'].' ms)'."\n";
        }

        if ($results !== []) {
            $response = apiRequest('POST', '/api/v1/agent/results', ['results' => $results]);
            echo 'Submitted: processed='.($response['processed'] ?? '?').' skipped='.($response['skipped'] ?? '?')."\n";
        }
    } catch (Throwable $exception) {
        fwrite(STDERR, '['.date('H:i:s').'] Error: '.$exception->getMessage()."\n");
    }

    if ($once) {
        break;
    }

    sleep($tickSeconds);
}
