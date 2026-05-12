<?php

namespace App\Enums;

enum InvoiceType: string
{
    case Initial = 'initial';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Initial',
            self::Adjustment => 'Adjustment',
        };
    }
}
