<?php

namespace App\Enums;

enum AdjustmentKind: string
{
    case Add = 'add';
    case Modify = 'modify';
    case Remove = 'remove';

    public function label(): string
    {
        return match ($this) {
            self::Add => 'Added scope',
            self::Modify => 'Modified scope',
            self::Remove => 'Removed scope',
        };
    }
}
