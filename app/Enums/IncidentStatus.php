<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Devam ediyor',
            self::Resolved => 'Çözüldü',
        };
    }
}
