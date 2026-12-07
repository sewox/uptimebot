<?php

namespace Database\Factories;

use App\Models\Monitor;
use App\Models\MonitorRegion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitorRegion>
 */
class MonitorRegionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'code' => fake()->unique()->lexify('???'),
            'label' => fake()->sentence(2),
            'is_active' => true,
        ];
    }
}
