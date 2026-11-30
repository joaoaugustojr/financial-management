<?php

namespace App\Data\Projection;

use Spatie\LaravelData\Data;

/**
 * A projected month's totals. Expenses already subtract what split invoices defer to the
 * next months; accumulated starts from the current month's predicted balance.
 */
class ProjectionMonthData extends Data
{
    public function __construct(
        public string $month,
        public bool $isOpen,
        public int $incomeCents,
        public int $deferredCents,
        public int $expensesCents,
        public int $balanceCents,
        public int $accumulatedCents,
    ) {}
}
