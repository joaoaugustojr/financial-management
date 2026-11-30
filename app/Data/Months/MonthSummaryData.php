<?php

namespace App\Data\Months;

use App\Data\CardStatements\CardStatementData;
use App\Enums\BillStatus;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

/**
 * Month totals, summed from the same rows the screen lists so the two never disagree.
 * A month holds a few dozen rows, so summing here is cheaper than a second query.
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

    /**
     * @param  Collection<int, BillData|CardStatementData>  $payables  bills and card invoices
     * @param  Collection<int, IncomeData>  $incomes
     */
    public static function fromRows(Collection $payables, Collection $incomes): self
    {
        return new self(
            incomeCents: (int) $incomes->sum('amountCents'),
            receivedCents: (int) $incomes->sum('receivedCents'),
            expensesCents: (int) $payables->sum('amountCents'),
            paidCents: (int) $payables->sum('paidCents'),
            pendingCount: $payables->where('status', BillStatus::Pending)->count(),
            overdueCount: $payables->where('status', BillStatus::Overdue)->count(),
        );
    }
}
