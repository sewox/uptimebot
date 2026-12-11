<?php

namespace App\Enums;

enum IncidentUpdateStatus: string
{
    case Investigating = 'investigating';
    case Identified = 'identified';
    case Monitoring = 'monitoring';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Investigating => __('İnceleniyor'),
            self::Identified => __('Tespit edildi'),
            self::Monitoring => __('İzleniyor'),
            self::Resolved => __('Çözüldü'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Investigating => 'rose',
            self::Identified => 'amber',
            self::Monitoring => 'sky',
            self::Resolved => 'emerald',
        };
    }
}
