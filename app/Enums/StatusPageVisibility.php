<?php

namespace App\Enums;

enum StatusPageVisibility: string
{
    case Public = 'public';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Public => __('Herkese açık'),
            self::Private => __('Özel (giriş gerekli)'),
        };
    }
}
