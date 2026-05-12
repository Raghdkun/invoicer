<?php

namespace App\Enums;

enum ContractStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case PartiallySigned = 'partially_signed';
    case FullySigned = 'fully_signed';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sent => 'Sent',
            self::PartiallySigned => 'Partially signed',
            self::FullySigned => 'Fully signed',
            self::Void => 'Void',
        };
    }
}
