<?php

namespace Database\Factories;

use App\Enums\IncidentUpdateStatus;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentUpdate>
 */
class IncidentUpdateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'incident_id' => Incident::factory(),
            'user_id' => null,
            'status' => IncidentUpdateStatus::Investigating,
            'body' => fake()->sentence(12),
            'is_public' => true,
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => IncidentUpdateStatus::Resolved,
            'body' => 'Hizmet yeniden çalışıyor.',
        ]);
    }

    public function internal(): static
    {
        return $this->state(fn (): array => [
            'is_public' => false,
        ]);
    }
}
