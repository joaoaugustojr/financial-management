<?php

namespace App\Actions\Months;

use App\Data\CardStatements\CardStatementData;
use App\Data\Months\BillData;
use App\Data\Months\IncomeData;
use App\Data\Months\MonthSummaryData;
use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\Income;
use App\Models\PaymentMonth;
use Carbon\CarbonImmutable;

class ShowMonthAction
{
    /**
     * Everything the month screen shows. A month not opened yet comes back empty.
     *
     * @return array{isOpen: bool, bills: list<BillData>, incomes: list<IncomeData>, statements: list<CardStatementData>, summary: MonthSummaryData}
     */
    public function handle(CarbonImmutable $month, CarbonImmutable $today): array
    {
        $bills = Bill::query()
            ->where('payment_month', $month)
            ->withClassification()
            ->with('installmentPlan')
            ->orderBy('due_date')
            ->orderBy('name')
            ->get()
            ->sortBy(fn (Bill $bill) => [$bill->subcategory->category->position, $bill->subcategory->category->id], SORT_REGULAR)
            ->map(fn (Bill $bill) => BillData::fromModel($bill, $today));

        $incomes = Income::query()
            ->where('payment_month', $month)
            ->orderByRaw('expected_on IS NULL, expected_on')
            ->orderBy('name')
            ->get()
            ->map(IncomeData::fromModel(...));

        $statements = CardStatement::query()
            ->where('payment_month', $month)
            ->withTotals()
            ->get()
            ->sortBy(fn (CardStatement $statement) => $statement->paymentSource->name)
            ->map(fn (CardStatement $statement) => CardStatementData::fromModel($statement, $today));

        return [
            'isOpen' => PaymentMonth::where('payment_month', $month)->exists(),
            'bills' => array_values($bills->all()),
            'incomes' => array_values($incomes->all()),
            'statements' => array_values($statements->all()),
            'summary' => MonthSummaryData::fromRows($bills->toBase()->concat($statements), $incomes),
        ];
    }
}
