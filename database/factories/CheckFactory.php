<?php

namespace Database\Factories;

use App\Enums\MonitorStatus;
use App\Models\Check;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Check>
 */
class CheckFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'status' => MonitorStatus::Up,
            'status_code' => 200,
            'response_time_ms' => fake()->numberBetween(35, 650),
            'error_message' => null,
            'checked_at' => now(),
        ];
    }

    public function down(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MonitorStatus::Down,
            'status_code' => null,
            'response_time_ms' => null,
            'error_message' => 'Connection timed out.',
        ]);
    }
}
