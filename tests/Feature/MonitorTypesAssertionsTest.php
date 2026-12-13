<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\Tag;
use App\Models\User;
use App\Monitoring\MonitorChecker;
use App\Support\MonitorPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MonitorTypesAssertionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dns_monitor_passes_when_expected_value_matches(): void
    {
        $checker = new class extends MonitorChecker
        {
            /** @var array<int, string> */
            public array $values = ['93.184.216.34'];

            /**
             * @return array<int, string>
             */
            protected function dnsValues(string $host, string $type): array
            {
                return $this->values;
            }
        };

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Dns,
            'url' => 'example.com',
            'dns_record_type' => 'A',
            'expected_dns_value' => '93.184.',
        ]);

        $this->assertSame(MonitorStatus::Up, $checker->check($monitor)->status);

        $monitor->expected_dns_value = '10.0.';
        $result = $checker->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('dns_value_mismatch', $result->cause);
    }

    public function test_dns_monitor_fails_when_no_records(): void
    {
        $checker = new class extends MonitorChecker
        {
            /**
             * @return array<int, string>
             */
            protected function dnsValues(string $host, string $type): array
            {
                return [];
            }
        };

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Dns,
            'url' => 'example.com',
            'dns_record_type' => 'A',
        ]);

        $result = $checker->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('dns_missing', $result->cause);
    }

    public function test_domain_monitor_uses_rdap_expiration(): void
    {
        Http::fake([
            'rdap.org/*' => Http::response([
                'events' => [
                    ['eventAction' => 'registration', 'eventDate' => '2020-01-01T00:00:00Z'],
                    ['eventAction' => 'expiration', 'eventDate' => now()->addDays(200)->toIso8601String()],
                ],
            ]),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Domain,
            'url' => 'example.com',
            'domain_expiry_threshold_days' => 30,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Up, $result->status);
        $this->assertNotNull($result->domainExpiresAt);
    }

    public function test_domain_monitor_fails_when_expiring_soon(): void
    {
        Http::fake([
            'rdap.org/*' => Http::response([
                'events' => [
                    ['eventAction' => 'expiration', 'eventDate' => now()->addDays(10)->toIso8601String()],
                ],
            ]),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Domain,
            'url' => 'example.com',
            'domain_expiry_threshold_days' => 30,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('domain_expiring', $result->cause);
    }

    public function test_response_header_assertion(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('ok', 200, ['X-Version' => '2.1.0']),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'expected_status_code' => 200,
            'expected_response_headers' => [['name' => 'X-Version', 'value' => '2.']],
        ]);

        $this->assertSame(MonitorStatus::Up, app(MonitorChecker::class)->check($monitor)->status);

        $monitor->expected_response_headers = [['name' => 'X-Version', 'value' => '9.']];
        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('response_header_mismatch', $result->cause);
    }

    public function test_json_path_assertion(): void
    {
        Http::fake([
            'https://example.com*' => Http::response(json_encode(['data' => ['status' => 'ok', 'count' => 3]]), 200, ['Content-Type' => 'application/json']),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'expected_status_code' => 200,
            'json_path' => 'data.status',
            'json_expected' => 'ok',
        ]);

        $this->assertSame(MonitorStatus::Up, app(MonitorChecker::class)->check($monitor)->status);

        $monitor->json_expected = 'degraded';
        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('json_value_mismatch', $result->cause);
    }

    public function test_presenter_series_includes_daily_downtime_from_incidents(): void
    {
        $monitor = Monitor::factory()->create();
        Incident::factory()->create([
            'monitor_id' => $monitor->id,
            'started_at' => now()->subHours(2),
            'resolved_at' => now()->subHour(),
            'duration_seconds' => 3600,
        ]);

        $series = MonitorPresenter::series($monitor, 7);
        $today = $series[array_key_last($series)];

        $this->assertSame(3600, $today['downtime_seconds']);
        $this->assertSame(0, $series[0]['downtime_seconds']);
    }

    public function test_monitor_can_be_cloned_with_tags_and_channels(): void
    {
        $user = User::factory()->create();
        $channel = NotificationChannel::factory()->email()->create();
        $monitor = Monitor::factory()->up()->create(['name' => 'Acme API']);
        $monitor->notificationChannels()->attach($channel);
        $monitor->tags()->attach(Tag::factory()->create(['name' => 'prod']));

        $response = $this->actingAs($user)->post(route('monitors.clone', $monitor));

        $copy = Monitor::query()->where('name', 'Acme API (kopya)')->sole();

        $response->assertRedirect(route('monitors.show', $copy));
        $this->assertSame(MonitorStatus::Pending, $copy->status);
        $this->assertSame(['prod'], $copy->tags()->pluck('name')->all());
        $this->assertTrue($copy->notificationChannels()->whereKey($channel->id)->exists());
    }
}
