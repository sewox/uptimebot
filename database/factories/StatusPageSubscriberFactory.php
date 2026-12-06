<?php

namespace Database\Factories;

use App\Models\StatusPage;
use App\Models\StatusPageSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StatusPageSubscriber>
 */
class StatusPageSubscriberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status_page_id' => StatusPage::factory(),
            'email' => fake()->unique()->safeEmail(),
            'token' => Str::random(64),
            'verified_at' => now(),
            'unsubscribed_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'verified_at' => null,
        ]);
    }

    public function unsubscribed(): static
    {
        return $this->state(fn (): array => [
            'unsubscribed_at' => now(),
        ]);
    }
}
