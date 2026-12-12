<?php

namespace App\Enums;

enum StatusPageVisibility: string
{
    case Public = 'public';
    case Private = 'private';
    case Password = 'password';

    public function label(): string
    {
        return match ($this) {
            self::Public => __('Herkese açık'),
            self::Private => __('Özel (giriş gerekli)'),
            self::Password => __('Parola korumalı'),
        };
    }
}
