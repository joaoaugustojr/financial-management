<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * An opened month's totals, the same the month screen shows: expenses are the category
 * blocks minus what split invoices defer, so the series may add up to more than them.
 */
class SpendingMonthData extends Data
{
    /**
     * @param  list<int>  $seriesCents  one per series, in the series order
     */
    public function __construct(
        public string $month,
        public int $incomeCents,
        public int $expensesCents,
        public array $seriesCents,
    ) {}
}
