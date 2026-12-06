<?php

namespace Database\Factories;

use App\Models\Monitor;
use App\Models\MonitorDailyStat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitorDailyStat>
 */
class MonitorDailyStatFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(250, 288);

        return [
            'monitor_id' => Monitor::factory(),
            'date' => today(),
            'total_checks' => $total,
            'successful_checks' => $total,
            'avg_response_time_ms' => fake()->numberBetween(40, 400),
        ];
    }
}
