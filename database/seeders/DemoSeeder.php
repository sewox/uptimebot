<?php

namespace Database\Seeders;

use App\Enums\ChannelType;
use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Check;
use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\MonitorDailyStat;
use App\Models\NotificationChannel;
use App\Models\Project;
use App\Models\StatusPage;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $project = Project::query()->firstOrCreate(
            ['slug' => 'echomind'],
            [
                'name' => 'EchoMind',
                'description' => 'Yapay zeka asistanı ürün ailesi.',
                'color' => '#6366f1',
            ],
        );

        $backupProject = Project::query()->firstOrCreate(
            ['slug' => 'syntropy'],
            [
                'name' => 'Syntropy',
                'description' => 'Altyapı ve gözlemlenebilirlik platformu.',
                'color' => '#0ea5e9',
            ],
        );

        $emailChannel = NotificationChannel::query()->firstOrCreate(
            ['name' => 'Ekip E-postası'],
            [
                'type' => ChannelType::Email,
                'config' => ['recipients' => 'ekip@example.com'],
                'is_active' => true,
            ],
        );

        $monitors = [
            [
                'name' => 'EchoMind Web',
                'type' => MonitorType::Http,
                'url' => 'https://example.com',
                'interval_seconds' => 300,
                'status' => MonitorStatus::Up,
                'response' => 182,
            ],
            [
                'name' => 'EchoMind API',
                'type' => MonitorType::Keyword,
                'url' => 'https://example.com',
                'keyword' => 'Example Domain',
                'interval_seconds' => 60,
                'status' => MonitorStatus::Up,
                'response' => 96,
            ],
            [
                'name' => 'GitHub Deposu',
                'type' => MonitorType::Http,
                'url' => 'https://github.com',
                'interval_seconds' => 600,
                'status' => MonitorStatus::Up,
                'response' => 241,
            ],
            [
                'name' => 'DNS Portu',
                'type' => MonitorType::Port,
                'url' => '1.1.1.1',
                'port' => 53,
                'interval_seconds' => 300,
                'status' => MonitorStatus::Up,
                'response' => 18,
            ],
            [
                'name' => 'Yedekleme Servisi',
                'type' => MonitorType::Http,
                'url' => 'https://httpbin.org/status/500',
                'interval_seconds' => 900,
                'status' => MonitorStatus::Down,
                'response' => null,
            ],
            [
                'name' => 'SSL · example.com',
                'type' => MonitorType::Ssl,
                'url' => 'example.com',
                'port' => 443,
                'interval_seconds' => 3600,
                'status' => MonitorStatus::Up,
                'response' => 34,
                'ssl_expires_at' => now()->addDays(72),
                'ssl_issuer' => "Let's Encrypt",
            ],
            [
                'name' => 'Gece Yedekleme',
                'type' => MonitorType::Heartbeat,
                'url' => '',
                'interval_seconds' => 3600,
                'status' => MonitorStatus::Up,
                'response' => null,
                'last_ping_at' => now()->subMinutes(18),
                'heartbeat_grace_seconds' => 600,
                'next_check_at' => now()->addMinutes(42),
            ],
        ];

        $created = [];

        foreach ($monitors as $index => $data) {
            $monitor = Monitor::query()->firstOrCreate(
                ['project_id' => $project->id, 'name' => $data['name']],
                [
                    'type' => $data['type'],
                    'url' => $data['url'],
                    'method' => 'GET',
                    'expected_status_code' => 200,
                    'keyword' => $data['keyword'] ?? null,
                    'port' => $data['port'] ?? null,
                    'interval_seconds' => $data['interval_seconds'],
                    'timeout_seconds' => 30,
                    'status' => $data['status'],
                    'last_checked_at' => now()->subMinutes($index * 3),
                    'next_check_at' => $data['next_check_at'] ?? now()->addMinutes(5),
                    'last_status_code' => $data['status'] === MonitorStatus::Up ? 200 : 500,
                    'last_response_time_ms' => $data['response'],
                    'last_error' => $data['status'] === MonitorStatus::Down ? 'Beklenen HTTP 200, alınan HTTP 500.' : null,
                    'ssl_expires_at' => $data['ssl_expires_at'] ?? null,
                    'ssl_issuer' => $data['ssl_issuer'] ?? null,
                    'last_ping_at' => $data['last_ping_at'] ?? null,
                    'heartbeat_grace_seconds' => $data['heartbeat_grace_seconds'] ?? 300,
                ],
            );

            $monitor->notificationChannels()->syncWithoutDetaching([$emailChannel->id]);
            $created[] = $monitor;

            for ($daysAgo = 89; $daysAgo >= 0; $daysAgo--) {
                $total = 288;
                $isBadDay = ($index === 0 && $daysAgo === 12) || ($index === 2 && $daysAgo === 41);
                $successful = $isBadDay ? 276 : $total;

                MonitorDailyStat::query()->updateOrCreate(
                    [
                        'monitor_id' => $monitor->id,
                        'date' => now()->subDays($daysAgo)->startOfDay(),
                    ],
                    [
                        'total_checks' => $total,
                        'successful_checks' => $successful,
                        'avg_response_time_ms' => $data['response'] !== null
                            ? $data['response'] + fake()->numberBetween(-25, 40)
                            : null,
                    ],
                );
            }
        }

        $web = $created[0];
        $api = $created[1];
        $backup = $created[4];

        MaintenanceWindow::query()->firstOrCreate(
            ['monitor_id' => $web->id, 'title' => 'Planlı altyapı bakımı'],
            [
                'description' => 'Uygulama sunucularında işletim sistemi güncellemesi yapılacak.',
                'starts_at' => now()->addDays(2)->setTime(2, 0),
                'ends_at' => now()->addDays(2)->setTime(4, 0),
            ],
        );

        if ($web->checks()->where('checked_at', '>=', now()->subDay())->doesntExist()) {
            $rows = [];

            for ($minutesAgo = 24 * 60; $minutesAgo >= 0; $minutesAgo -= 10) {
                foreach ([[$web, 182], [$api, 96]] as [$monitor, $base]) {
                    $rows[] = [
                        'monitor_id' => $monitor->id,
                        'status' => MonitorStatus::Up->value,
                        'status_code' => 200,
                        'response_time_ms' => $base + fake()->numberBetween(-30, 90),
                        'error_message' => null,
                        'checked_at' => now()->subMinutes($minutesAgo),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            Check::query()->insert($rows);
        }

        Incident::query()->firstOrCreate(
            ['monitor_id' => $web->id, 'started_at' => now()->subDays(12)->setTime(3, 12)],
            [
                'status' => IncidentStatus::Resolved,
                'cause' => 'timeout',
                'message' => 'Bağlantı 30 saniye içinde kurulamadı.',
                'resolved_at' => now()->subDays(12)->setTime(3, 26),
                'duration_seconds' => 14 * 60,
            ],
        );

        Incident::query()->firstOrCreate(
            ['monitor_id' => $backup->id, 'resolved_at' => null],
            [
                'status' => IncidentStatus::Open,
                'cause' => 'status_code',
                'message' => 'Beklenen HTTP 200, alınan HTTP 500.',
                'started_at' => now()->subMinutes(38),
            ],
        );

        $statusPage = StatusPage::query()->firstOrCreate(
            ['slug' => 'echomind'],
            [
                'name' => 'EchoMind Durumu',
                'headline' => 'EchoMind servislerinin güncel durumu',
                'description' => 'Bu sayfa EchoMind ürün ailesinin canlı durumunu gösterir.',
                'accent_color' => '#6366f1',
                'is_published' => true,
            ],
        );

        $sync = [];

        foreach ($created as $index => $monitor) {
            $sync[$monitor->id] = ['display_order' => $index];
        }

        $statusPage->monitors()->sync($sync);

        StatusPage::query()->firstOrCreate(
            ['slug' => 'syntropy'],
            [
                'name' => 'Syntropy Durumu',
                'headline' => 'Altyapı durumu',
                'description' => 'Syntropy platformu ve veri düzlemi durumu.',
                'accent_color' => '#0ea5e9',
                'is_published' => true,
            ],
        );
    }
}
