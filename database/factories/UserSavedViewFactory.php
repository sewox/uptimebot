<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserSavedView;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserSavedView>
 */
class UserSavedViewFactory extends Factory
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
            'name' => fake()->words(2, true),
            'filters' => ['status' => 'down'],
        ];
    }
}
