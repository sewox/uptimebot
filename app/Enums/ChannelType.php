<?php

namespace App\Enums;

enum ChannelType: string
{
    case Email = 'email';
    case Telegram = 'telegram';
    case Webhook = 'webhook';
    case Slack = 'slack';
    case Discord = 'discord';
    case Ntfy = 'ntfy';
    case Teams = 'teams';
    case Pushover = 'pushover';

    public function label(): string
    {
        return match ($this) {
            self::Email => __('E-posta'),
            self::Telegram => 'Telegram',
            self::Webhook => 'Webhook',
            self::Slack => 'Slack',
            self::Discord => 'Discord',
            self::Ntfy => 'ntfy',
            self::Teams => 'Microsoft Teams',
            self::Pushover => 'Pushover',
        };
    }
}
