<?php

namespace Database\Factories;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'status' => IncidentStatus::Open,
            'cause' => 'timeout',
            'message' => 'Bağlantı zaman aşımına uğradı.',
            'started_at' => now()->subMinutes(12),
            'resolved_at' => null,
            'duration_seconds' => null,
        ];
    }

    public function resolved(): static
    {
        return $this->state(function (array $attributes): array {
            $startedAt = now()->subHours(2);
            $resolvedAt = now()->subHour();

            return [
                'status' => IncidentStatus::Resolved,
                'started_at' => $startedAt,
                'resolved_at' => $resolvedAt,
                'duration_seconds' => (int) $startedAt->diffInSeconds($resolvedAt),
            ];
        });
    }
}
