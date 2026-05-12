<?php

namespace App\Enums;

enum AdjustmentStatus: string
{
    case Proposed = 'proposed';
    case Invoiced = 'invoiced';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'Proposed',
            self::Invoiced => 'Invoiced',
            self::Rejected => 'Rejected',
        };
    }
}
