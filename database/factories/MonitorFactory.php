<?php

namespace Database\Factories;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => fake()->unique()->words(2, true),
            'type' => MonitorType::Http,
            'url' => 'https://example.com',
            'method' => 'GET',
            'expected_status_code' => 200,
            'keyword' => null,
            'keyword_case_sensitive' => false,
            'port' => null,
            'interval_seconds' => 300,
            'timeout_seconds' => 30,
            'verify_ssl' => true,
            'follow_redirects' => true,
            'ssl_expiry_threshold_days' => 14,
            'ssl_expires_at' => null,
            'ssl_issuer' => null,
            'is_active' => true,
            'failure_threshold' => 2,
            'recovery_threshold' => 1,
            'status' => MonitorStatus::Pending,
            'last_checked_at' => null,
            'next_check_at' => now(),
            'last_status_code' => null,
            'last_response_time_ms' => null,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
            'last_error' => null,
            'heartbeat_token' => null,
            'last_ping_at' => null,
            'heartbeat_grace_seconds' => 300,
        ];
    }

    public function up(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MonitorStatus::Up,
            'last_checked_at' => now(),
            'last_status_code' => 200,
            'last_response_time_ms' => fake()->numberBetween(40, 400),
        ]);
    }

    public function down(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MonitorStatus::Down,
            'last_checked_at' => now(),
            'consecutive_failures' => 2,
            'last_error' => 'Connection timed out after 30 seconds.',
        ]);
    }

    public function paused(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function keyword(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => MonitorType::Keyword,
            'keyword' => 'Hesabım',
        ]);
    }

    public function port(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => MonitorType::Port,
            'url' => 'example.com',
            'port' => 443,
        ]);
    }

    public function ssl(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => MonitorType::Ssl,
            'url' => 'example.com',
            'port' => 443,
            'method' => 'GET',
            'expected_status_code' => 200,
            'keyword' => null,
            'follow_redirects' => false,
            'ssl_expiry_threshold_days' => 14,
            'ssl_expires_at' => now()->addDays(60),
            'ssl_issuer' => "Let's Encrypt",
        ]);
    }

    public function heartbeat(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => MonitorType::Heartbeat,
            'url' => '',
            'method' => 'GET',
            'expected_status_code' => 200,
            'keyword' => null,
            'port' => null,
            'verify_ssl' => false,
            'follow_redirects' => false,
            'status' => MonitorStatus::Up,
            'last_ping_at' => now(),
            'next_check_at' => now()->addSeconds(600),
            'heartbeat_grace_seconds' => 300,
        ]);
    }
}
