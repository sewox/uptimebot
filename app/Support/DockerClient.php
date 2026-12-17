<?php

namespace App\Support;

use RuntimeException;

/**
 * Minimal Docker Engine API client over unix/tcp sockets using streams
 * (no Docker socket extension required). Endpoints look like
 * unix:///var/run/docker.sock, tcp://host:2375 or https://host:2376.
 */
class DockerClient
{
    public function __construct(
        private readonly ?string $endpoint = null,
        private readonly int $timeoutSeconds = 10,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listContainers(bool $all = true): array
    {
        $containers = $this->request('GET', '/containers/json?all='.($all ? '1' : '0'));

        return is_array($containers) ? $containers : [];
    }

    /**
     * @return array<string, mixed>|null Null when the container does not exist.
     */
    public function inspect(string $identifier): ?array
    {
        try {
            $result = $this->request('GET', '/containers/'.rawurlencode($identifier).'/json');
        } catch (RuntimeException $exception) {
            if (str_contains($exception->getMessage(), '404')) {
                return null;
            }

            throw $exception;
        }

        return is_array($result) ? $result : null;
    }

    private function request(string $method, string $path): mixed
    {
        $endpoint = $this->endpoint ?: (string) config('uptime.docker_endpoint', 'unix:///var/run/docker.sock');
        [$remote, $hostHeader, $useSsl, $prefix] = $this->transport($endpoint);

        $socket = @stream_socket_client($remote, $errno, $errstr, $this->timeoutSeconds);

        if ($socket === false) {
            throw new RuntimeException(__('Docker bağlantısı kurulamadı: :error (:code)', ['error' => $errstr, 'code' => $errno]));
        }

        stream_set_timeout($socket, $this->timeoutSeconds);

        $request = "{$method} {$prefix}{$path} HTTP/1.1\r\nHost: {$hostHeader}\r\nAccept: application/json\r\nConnection: close\r\n\r\n";
        fwrite($socket, $request);
        $raw = stream_get_contents($socket);
        fclose($socket);

        if ($raw === false || $raw === '') {
            throw new RuntimeException(__('Docker yanıtı alınamadı.'));
        }

        return $this->decodeResponse($raw);
    }

    /**
     * @return array{string, string, bool, string}
     */
    private function transport(string $endpoint): array
    {
        $parts = parse_url($endpoint);
        $scheme = strtolower((string) ($parts['scheme'] ?? 'unix'));

        if ($scheme === 'unix') {
            $socketPath = ($parts['path'] ?? '/var/run/docker.sock') ?: '/var/run/docker.sock';

            return ['unix://'.$socketPath, 'localhost', false, ''];
        }

        $host = (string) ($parts['host'] ?? 'localhost');
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 2376 : 2375));
        $transport = $scheme === 'https' ? 'ssl' : 'tcp';
        $prefix = rtrim((string) ($parts['path'] ?? ''), '/');

        return ["{$transport}://{$host}:{$port}", $host.':'.$port, $scheme === 'https', $prefix];
    }

    private function decodeResponse(string $raw): mixed
    {
        $splitAt = strpos($raw, "\r\n\r\n");

        if ($splitAt === false) {
            throw new RuntimeException(__('Docker yanıtı çözümlenemedi.'));
        }

        $headers = substr($raw, 0, $splitAt);
        $body = substr($raw, $splitAt + 4);
        $statusLine = strtok($headers, "\r\n");
        preg_match('#^HTTP/\S+\s+(\d+)#', (string) $statusLine, $match);
        $status = (int) ($match[1] ?? 0);

        if (stripos($headers, 'Transfer-Encoding: chunked') !== false) {
            $body = $this->decodeChunked($body);
        }

        if ($status >= 400) {
            $message = $body !== '' ? trim($body) : 'HTTP '.$status;
            $decodedError = json_decode($body, true);
            $message = is_array($decodedError) && isset($decodedError['message'])
                ? (string) $decodedError['message']
                : $message;

            throw new RuntimeException("Docker API {$status}: {$message}");
        }

        if ($body === '') {
            return null;
        }

        $decoded = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException(__('Docker yanıtı JSON değil.'));
        }

        return $decoded;
    }

    private function decodeChunked(string $body): string
    {
        $decoded = '';
        $offset = 0;
        $length = strlen($body);

        while ($offset < $length) {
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

        return $decoded;
    }
}
