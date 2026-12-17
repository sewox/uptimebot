<?php

namespace App\Support;

use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Models\Tag;
use Illuminate\Support\Carbon;

class MonitorWriter
{
    /**
     * @param  array<string, mixed>  $data  Validated monitor request data.
     */
    public function create(array $data): Monitor
    {
        $channelIds = $data['notification_channels'] ?? [];
        $tagNames = $data['tags'] ?? [];
        $regionCodes = $data['regions'] ?? [];
        unset($data['notification_channels'], $data['tags'], $data['regions']);

        $data = $this->normalize($data);
        $data['next_check_at'] = $data['is_active'] ? $this->initialNextCheckAt($data) : null;

        $monitor = Monitor::create($data);
        $monitor->notificationChannels()->sync($channelIds);
        $this->syncTags($monitor, $tagNames);
        $this->syncRegions($monitor, $regionCodes);

        return $monitor;
    }

    /**
     * @param  array<string, mixed>  $data  Validated monitor request data.
     */
    public function update(Monitor $monitor, array $data): Monitor
    {
        $wasActive = $monitor->is_active;
        $channelIds = $data['notification_channels'] ?? [];
        $tagNames = $data['tags'] ?? [];
        $regionCodes = $data['regions'] ?? [];
        unset($data['notification_channels'], $data['tags'], $data['regions']);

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
        $this->syncRegions($monitor, $regionCodes);

        return $monitor;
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
     * @param  array<int, string>  $codes
     */
    private function syncRegions(Monitor $monitor, array $codes): void
    {
        $codes = collect($codes)
            ->map(fn (string $code): string => strtolower(trim($code)))
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values();

        $monitor->regions()->whereNotIn('code', $codes->all())->delete();

        foreach ($codes as $code) {
            $monitor->regions()->updateOrCreate(
                ['code' => $code],
                ['label' => ucfirst($code), 'is_active' => true],
            );
        }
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

        if ($type === MonitorType::Docker) {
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
    public function initialNextCheckAt(array $data): Carbon
    {
        if (($data['type'] ?? null) === MonitorType::Heartbeat->value) {
            return now()->addSeconds((int) $data['interval_seconds'] + (int) $data['heartbeat_grace_seconds']);
        }

        return now();
    }
}
