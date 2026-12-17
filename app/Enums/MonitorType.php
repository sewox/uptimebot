<?php

namespace App\Enums;

enum MonitorType: string
{
    case Http = 'http';
    case Keyword = 'keyword';
    case Port = 'port';
    case Ssl = 'ssl';
    case Heartbeat = 'heartbeat';
    case Dns = 'dns';
    case Domain = 'domain';
    case Docker = 'docker';

    public function label(): string
    {
        return match ($this) {
            self::Http => 'HTTP / HTTPS',
            self::Keyword => __('Anahtar Kelime'),
            self::Port => 'Port (TCP)',
            self::Ssl => __('SSL Sertifikası'),
            self::Heartbeat => 'Heartbeat / Cron',
            self::Dns => __('DNS sorgusu'),
            self::Domain => __('Alan adı süresi'),
            self::Docker => __('Docker container'),
        };
    }

    public function requiresUrl(): bool
    {
        return match ($this) {
            self::Http, self::Keyword, self::Ssl => true,
            self::Port, self::Heartbeat => false,
        };
    }

    public function requiresKeyword(): bool
    {
        return $this === self::Keyword;
    }

    public function requiresPort(): bool
    {
        return $this === self::Port || $this === self::Ssl;
    }

    public function usesHttp(): bool
    {
        return $this === self::Http || $this === self::Keyword;
    }

    public function requiresExpectedStatus(): bool
    {
        return $this->usesHttp();
    }
}
