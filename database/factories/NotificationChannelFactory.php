<?php

namespace Database\Factories;

use App\Enums\ChannelType;
use App\Models\NotificationChannel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationChannel>
 */
class NotificationChannelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'type' => ChannelType::Webhook,
            'config' => ['url' => 'https://example.com/hooks/uptime'],
            'is_active' => true,
        ];
    }

    public function email(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ChannelType::Email,
            'config' => ['recipients' => 'ekip@example.com'],
        ]);
    }

    public function telegram(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ChannelType::Telegram,
            'config' => ['bot_token' => '123456:ABC', 'chat_id' => '-100123'],
        ]);
    }

    public function slack(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ChannelType::Slack,
            'config' => ['webhook_url' => 'https://hooks.slack.com/services/test'],
        ]);
    }

    public function discord(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ChannelType::Discord,
            'config' => ['webhook_url' => 'https://discord.com/api/webhooks/test'],
        ]);
    }

    public function teams(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ChannelType::Teams,
            'config' => ['webhook_url' => 'https://example.com/teams/test'],
        ]);
    }

    public function pushover(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ChannelType::Pushover,
            'config' => ['api_token' => 'app-token', 'user_key' => 'user-key'],
        ]);
    }

    public function ntfy(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ChannelType::Ntfy,
            'config' => [
                'server_url' => 'https://ntfy.sh',
                'topic' => 'uptimebot-test',
                'token' => 'tk_test',
            ],
        ]);
    }
}
