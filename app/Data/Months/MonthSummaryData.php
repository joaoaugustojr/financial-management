<?php

namespace App\Data\Months;

use App\Data\CardStatements\CardStatementData;
use App\Data\CardStatements\ThirdPartyShareData;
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
     * Expenses are the expense blocks (bills plus my own card spending, third parties out)
     * minus what split invoices leave for the next months. Paid counts what left the account
     * for me: a paid invoice without the third parties' share, so money other people owe or
     * pay back never moves my balances.
     *
     * @param  list<ExpenseGroupData>  $groups
     * @param  list<CardStatementData>  $statements
     * @param  Collection<int, IncomeData>  $incomes
     */
    public static function fromRows(array $groups, array $statements, Collection $incomes): self
    {
        $statements = collect($statements);
        $payables = collect($groups)->flatMap(fn (ExpenseGroupData $group) => $group->bills)->concat($statements);
        $billsPaid = (int) collect($groups)->flatMap(fn (ExpenseGroupData $group) => $group->bills)->sum('paidCents');
        $invoicesPaid = (int) $statements->sum(fn (CardStatementData $statement) => $statement->paidCents === null
            ? 0
            : max(0, $statement->paidCents - array_sum(array_map(fn (ThirdPartyShareData $share) => $share->totalCents, $statement->thirdParties))));

        return new self(
            incomeCents: (int) $incomes->sum('amountCents'),
            receivedCents: (int) $incomes->sum('receivedCents'),
            expensesCents: (int) collect($groups)->sum('totalCents') - (int) $statements->sum('deferredCents'),
            paidCents: $billsPaid + $invoicesPaid,
            pendingCount: $payables->where('status', BillStatus::Pending)->count(),
            overdueCount: $payables->where('status', BillStatus::Overdue)->count(),
        );
    }
}
