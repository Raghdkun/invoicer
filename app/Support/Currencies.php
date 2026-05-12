<?php

namespace App\Support;

/**
 * Curated list of accepted currency codes. Kept in lockstep with
 * resources/js/lib/currencies.ts — update both when adding entries.
 */
class Currencies
{
    private const CODES = [
        'USD', 'EUR', 'GBP', 'SYP', 'JOD', 'SAR', 'AED',
        'EGP', 'TRY', 'ILS', 'QAR', 'KWD', 'CAD', 'AUD',
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return self::CODES;
    }
}
