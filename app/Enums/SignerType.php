<?php

namespace App\Enums;

enum SignerType: string
{
    case Admin = 'admin';
    case Client = 'client';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Service provider',
            self::Client => 'Client',
        };
    }
}
