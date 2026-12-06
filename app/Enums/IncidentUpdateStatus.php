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
            self::Investigating => 'İnceleniyor',
            self::Identified => 'Tespit edildi',
            self::Monitoring => 'İzleniyor',
            self::Resolved => 'Çözüldü',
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
