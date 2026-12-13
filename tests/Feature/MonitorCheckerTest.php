<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Models\MonitorDailyStat;
use App\Monitoring\MonitorChecker;
use App\Support\MonitorPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MonitorCheckerTest extends TestCase
{
    use RefreshDatabase;

    public function test_http_monitor_returns_up_for_expected_status_code(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('Hello world', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'expected_status_code' => 200,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Up, $result->status);
        $this->assertSame(200, $result->statusCode);
        $this->assertNotNull($result->responseTimeMs);
        $this->assertNull($result->errorMessage);
    }

    public function test_http_monitor_returns_down_for_unexpected_status_code(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('Service unavailable', 503),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'expected_status_code' => 200,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame(503, $result->statusCode);
        $this->assertSame('status_code', $result->cause);
        $this->assertStringContainsString('Beklenen HTTP 200', (string) $result->errorMessage);
    }

    public function test_keyword_monitor_checks_page_content_case_insensitively(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('Hello WELCOME to the status page', 200),
        ]);

        $monitor = Monitor::factory()->keyword()->create([
            'url' => 'https://example.com',
            'keyword' => 'welcome',
            'keyword_case_sensitive' => false,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Up, $result->status);
    }

    public function test_keyword_monitor_returns_down_when_keyword_is_missing(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('Bakım çalışması', 200),
        ]);

        $monitor = Monitor::factory()->keyword()->create([
            'url' => 'https://example.com',
            'keyword' => 'Hesabım',
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('keyword_missing', $result->cause);
        $this->assertStringContainsString('Anahtar kelime bulunamadı', (string) $result->errorMessage);
    }

    public function test_http_monitor_returns_down_when_connection_fails(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('connection', $result->cause);
    }

    public function test_port_monitor_returns_down_when_port_is_not_configured(): void
    {
        $monitor = Monitor::factory()->port()->create([
            'port' => null,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('configuration', $result->cause);
    }

    public function test_ssl_monitor_returns_down_when_tls_connection_fails(): void
    {
        $monitor = Monitor::factory()->ssl()->create([
            'url' => '127.0.0.1',
            'port' => 1,
            'timeout_seconds' => 1,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('ssl_connection', $result->cause);
    }

    public function test_http_monitor_sends_configured_headers(): void
    {
        Http::fake([
            'https://api.example.com*' => Http::response('ok', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://api.example.com',
            'headers' => [
                'X-Custom-Token' => 'secret-token',
                'X-Env' => 'prod',
            ],
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        Http::assertSent(function ($request) {
            return $request->hasHeader('X-Custom-Token', 'secret-token')
                && $request->hasHeader('X-Env', 'prod');
        });

        $this->assertSame(MonitorStatus::Up, $result->status);
    }

    public function test_http_monitor_sends_basic_auth_credentials(): void
    {
        Http::fake([
            'https://api.example.com*' => Http::response('ok', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://api.example.com',
            'auth_type' => 'basic',
            'auth_username' => 'monitor-user',
            'auth_password' => 'secret-pass',
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        Http::assertSent(function ($request) {
            $expected = 'Basic '.base64_encode('monitor-user:secret-pass');

            return $request->hasHeader('Authorization', $expected);
        });

        $this->assertSame(MonitorStatus::Up, $result->status);
    }

    public function test_http_monitor_sends_bearer_token(): void
    {
        Http::fake([
            'https://api.example.com*' => Http::response('ok', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://api.example.com',
            'auth_type' => 'bearer',
            'auth_password' => 'bearer-token-123',
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Bearer bearer-token-123');
        });

        $this->assertSame(MonitorStatus::Up, $result->status);
    }

    public function test_http_monitor_sends_post_body_and_matches_expected_body_regex(): void
    {
        Http::fake([
            'https://api.example.com*' => Http::response('{"status":"ok"}', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://api.example.com',
            'method' => 'POST',
            'post_body' => [
                'status' => 'ok',
            ],
            'expected_body_regex' => '/"status":"ok"/',
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Content-Type', 'application/json')
                && $request->body() === '{"status":"ok"}';
        });

        $this->assertSame(MonitorStatus::Up, $result->status);
    }

    public function test_http_monitor_returns_down_when_expected_body_regex_does_not_match(): void
    {
        Http::fake([
            'https://api.example.com*' => Http::response('{"status":"error"}', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://api.example.com',
            'method' => 'POST',
            'post_body' => [
                'status' => 'ok',
            ],
            'expected_body_regex' => '/"status":"ok"/',
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('expected_body_regex_missing', $result->cause);
    }

    public function test_http_monitor_returns_down_when_expected_body_is_missing(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('Hello world', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'expected_body' => 'Goodbye world',
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('expected_body_missing', $result->cause);
    }

    public function test_http_monitor_returns_down_when_response_time_threshold_is_exceeded(): void
    {
        Http::fake(function () {
            usleep(2000);

            return Http::response('Hello world', 200);
        });

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'max_response_time_ms' => 1,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame(MonitorStatus::Down, $result->status);
        $this->assertSame('response_time_threshold', $result->cause);
    }

    public function test_sla_breach_is_reported_when_uptime_is_below_target(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('Hello world', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'expected_status_code' => 200,
            'sla_percentage' => 99.9,
        ]);

        MonitorDailyStat::create([
            'monitor_id' => $monitor->id,
            'date' => now()->toDateString(),
            'total_checks' => 100,
            'successful_checks' => 99,
        ]);

        $payload = MonitorPresenter::payload($monitor, 30);

        $this->assertSame(99.9, $payload['sla_percentage']);
        $this->assertTrue($payload['sla_breach']);
    }

    public function test_sla_breach_is_not_reported_when_uptime_meets_target(): void
    {
        Http::fake([
            'https://example.com*' => Http::response('Hello world', 200),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'expected_status_code' => 200,
            'sla_percentage' => 99.9,
        ]);

        MonitorDailyStat::create([
            'monitor_id' => $monitor->id,
            'date' => now()->toDateString(),
            'total_checks' => 100,
            'successful_checks' => 100,
        ]);

        $payload = MonitorPresenter::payload($monitor, 30);

        $this->assertSame(99.9, $payload['sla_percentage']);
        $this->assertFalse($payload['sla_breach']);
    }

    public function test_checker_error_messages_are_localized_to_english(): void
    {
        app()->setLocale('en');

        Http::fake([
            'https://example.com*' => Http::response('Service unavailable', 503),
        ]);

        $monitor = Monitor::factory()->create([
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'expected_status_code' => 200,
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertSame('Expected HTTP 200, received HTTP 503.', $result->errorMessage);
    }
}
