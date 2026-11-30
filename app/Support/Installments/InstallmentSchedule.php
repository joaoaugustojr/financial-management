<?php

namespace App\Support\Installments;

use Carbon\CarbonImmutable;

/**
 * Pure month arithmetic for an installment plan. The position k/n is always
 * computed from the first month, never stored.
 */
final readonly class InstallmentSchedule
{
    public function __construct(
        public CarbonImmutable $firstMonth,
        public int $count,
    ) {}

    public function lastMonth(): CarbonImmutable
    {
        return $this->firstMonth->addMonthsNoOverflow($this->count - 1);
    }

    /**
     * Which installment falls in the given month (1-based), or null outside the plan.
     */
    public function numberIn(CarbonImmutable $month): ?int
    {
        $number = $this->ordinal($month);

        return $number >= 1 && $number <= $this->count ? $number : null;
    }

    /**
     * "k/n" of the installment that falls in the month, or null outside the plan.
     */
    public function labelIn(CarbonImmutable $month): ?string
    {
        $number = $this->numberIn($month);

        return $number === null ? null : self::label($number, $this->count);
    }

    public static function label(int $number, int $count): string
    {
        return "{$number}/{$count}";
    }

    public function dueUpTo(CarbonImmutable $month): int
    {
        return max(0, min($this->count, $this->ordinal($month)));
    }

    /**
     * Position of the month relative to the first one (1 = first month; can fall outside 1..count).
     */
    private function ordinal(CarbonImmutable $month): int
    {
        return ($month->year - $this->firstMonth->year) * 12 + ($month->month - $this->firstMonth->month) + 1;
    }
}
