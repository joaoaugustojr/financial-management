<?php

namespace App\Support\Money;

use InvalidArgumentException;

/**
 * Money is stored as integer cents. Input arrives the Brazilian way: "1.234,56",
 * "1234,5" or "1234" (dot only as thousands separator, comma for decimals).
 */
final class Money
{
    public const PATTERN = '/^(\d{1,3}(\.\d{3})+|\d+)(,\d{1,2})?$/';

    public static function toCents(string $input): int
    {
        $input = trim($input);

        if (preg_match(self::PATTERN, $input) !== 1) {
            throw new InvalidArgumentException("Invalid money input [{$input}].");
        }

        [$units, $decimals] = array_pad(explode(',', str_replace('.', '', $input)), 2, '0');

        return ((int) $units * 100) + (int) str_pad($decimals, 2, '0');
    }
}
