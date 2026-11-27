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
        $number = $this->monthsBetween($this->firstMonth, $month->startOfMonth()) + 1;

        return $number >= 1 && $number <= $this->count ? $number : null;
    }

    /**
     * How many installments are due up to and including the given month.
     */
    public function dueUpTo(CarbonImmutable $month): int
    {
        $number = $this->monthsBetween($this->firstMonth, $month->startOfMonth()) + 1;

        return max(0, min($this->count, $number));
    }

    private function monthsBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return ($to->year - $from->year) * 12 + ($to->month - $from->month);
    }
}
