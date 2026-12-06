<?php

namespace Database\Factories;

use App\Models\Monitor;
use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationLog>
 */
class NotificationLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'incident_id' => null,
            'notification_channel_id' => null,
            'event' => 'incident_opened',
            'status' => 'sent',
            'error' => null,
        ];
    }
}
