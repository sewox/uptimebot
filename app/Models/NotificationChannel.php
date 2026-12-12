<?php

namespace App\Models;

use App\Enums\ChannelType;
use Database\Factories\NotificationChannelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'type', 'config', 'is_active'])]
class NotificationChannel extends Model
{
    /** @use HasFactory<NotificationChannelFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ChannelType::class,
            'config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Monitor, $this>
     */
    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class);
    }

    public function summary(): string
    {
        return match ($this->type) {
            ChannelType::Email => (string) ($this->config['recipients'] ?? ''),
            ChannelType::Telegram => (string) ($this->config['chat_id'] ?? ''),
            ChannelType::Webhook => (string) ($this->config['url'] ?? ''),
            ChannelType::Slack, ChannelType::Discord, ChannelType::Teams => (string) ($this->config['webhook_url'] ?? ''),
            ChannelType::Pushover => (string) ($this->config['user_key'] ?? ''),
            ChannelType::Ntfy => trim((string) ($this->config['server_url'] ?? 'https://ntfy.sh'), '/')
                .'/'.(string) ($this->config['topic'] ?? ''),
        };
    }
}
