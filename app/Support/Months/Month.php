<?php

namespace App\Support\Months;

use Carbon\CarbonImmutable;

/**
 * A month as it travels in URLs and forms ("2027-01"), stored as its first day.
 */
final class Month
{
    public const PATTERN = '[0-9]{4}-(0[1-9]|1[0-2])';

    public static function parse(string $month): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $month);
    }

    public static function format(CarbonImmutable $month): string
    {
        return $month->format('Y-m');
    }
}
