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
        public int $repaidCents,
        public int $lentCents,
        public int $pendingCount,
        public int $overdueCount,
    ) {}

    /**
     * Expenses are the expense blocks (bills plus my own card spending, third parties out)
     * minus what split invoices leave for the next months. Paid counts what actually left
     * the account, whole invoices included. Repaid and lent are money people paid me back
     * and money I lent within the month: they move the realized balance only.
     *
     * @param  list<ExpenseGroupData>  $groups
     * @param  list<CardStatementData>  $statements
     * @param  Collection<int, IncomeData>  $incomes
     */
    public static function fromRows(array $groups, array $statements, Collection $incomes, int $repaidCents, int $lentCents): self
    {
        $statements = collect($statements);
        $payables = collect($groups)->flatMap(fn (ExpenseGroupData $group) => $group->bills)->concat($statements);

        return new self(
            incomeCents: (int) $incomes->sum('amountCents'),
            receivedCents: (int) $incomes->sum('receivedCents'),
            expensesCents: (int) collect($groups)->sum('totalCents') - (int) $statements->sum('deferredCents'),
            paidCents: (int) $payables->sum('paidCents'),
            repaidCents: $repaidCents,
            lentCents: $lentCents,
            pendingCount: $payables->where('status', BillStatus::Pending)->count(),
            overdueCount: $payables->where('status', BillStatus::Overdue)->count(),
        );
    }
}
