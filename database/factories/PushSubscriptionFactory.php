<?php

namespace Database\Factories;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PushSubscription>
 */
class PushSubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'endpoint' => 'https://push.example.com/'.fake()->uuid(),
            'p256dh' => 'BDtest-p256dh-key-material-for-factories-only-1234567890abcde',
            'auth' => 'test-auth-secret-16byt',
        ];
    }
}
