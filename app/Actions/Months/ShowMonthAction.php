<?php

namespace App\Actions\Months;

use App\Data\Months\BillData;
use App\Data\Months\IncomeData;
use App\Data\Months\MonthSummaryData;
use App\Models\Bill;
use App\Models\Income;
use App\Models\PaymentMonth;
use Carbon\CarbonImmutable;

class ShowMonthAction
{
    /**
     * Everything the month screen shows. A month not opened yet comes back empty.
     *
     * @return array{isOpen: bool, bills: list<BillData>, incomes: list<IncomeData>, summary: MonthSummaryData}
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

        return [
            'isOpen' => PaymentMonth::where('payment_month', $month)->exists(),
            'bills' => array_values($bills->all()),
            'incomes' => array_values($incomes->all()),
            'summary' => $this->summary($month, $today),
        ];
    }

    private function summary(CarbonImmutable $month, CarbonImmutable $today): MonthSummaryData
    {
        $bills = Bill::query()
            ->where('payment_month', $month)
            ->toBase()
            ->selectRaw('coalesce(sum(coalesce(paid_cents, expected_cents)), 0) as expenses')
            ->selectRaw('coalesce(sum(paid_cents), 0) as paid')
            ->selectRaw('count(*) filter (where paid_on is null and due_date >= ?) as pending', [$today->toDateString()])
            ->selectRaw('count(*) filter (where paid_on is null and due_date < ?) as overdue', [$today->toDateString()])
            ->first();

        $incomes = Income::query()
            ->where('payment_month', $month)
            ->toBase()
            ->selectRaw('coalesce(sum(coalesce(received_cents, expected_cents)), 0) as income')
            ->selectRaw('coalesce(sum(received_cents), 0) as received')
            ->first();

        return new MonthSummaryData(
            incomeCents: (int) $incomes->income,
            receivedCents: (int) $incomes->received,
            expensesCents: (int) $bills->expenses,
            paidCents: (int) $bills->paid,
            pendingCount: (int) $bills->pending,
            overdueCount: (int) $bills->overdue,
        );
    }
}
