<?php

namespace Database\Factories;

use App\Models\StatusPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusPage>
 */
class StatusPageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'headline' => 'Sistem Durumu',
            'description' => 'Hizmetlerimizin güncel durumu.',
            'accent_color' => '#22c55e',
            'is_published' => true,
        ];
    }
}
