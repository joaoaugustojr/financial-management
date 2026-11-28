<?php

namespace App\Data\Months;

use Spatie\LaravelData\Data;

/**
 * Month totals. Forecast amounts use the real value once a bill is paid or an income received.
 */
class MonthSummaryData extends Data
{
    public function __construct(
        public int $incomeCents,
        public int $receivedCents,
        public int $expensesCents,
        public int $paidCents,
        public int $pendingCount,
        public int $overdueCount,
    ) {}
}
