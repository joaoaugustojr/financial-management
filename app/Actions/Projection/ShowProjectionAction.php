<?php

namespace App\Actions\Projection;

use App\Data\Projection\EndingInstallmentData;
use App\Data\Projection\ProjectionCellData;
use App\Data\Projection\ProjectionGroupData;
use App\Data\Projection\ProjectionMonthData;
use App\Data\Projection\ProjectionRowData;
use App\Enums\CategoryIcon;
use App\Enums\PaymentKind;
use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\RecurringIncome;
use App\Models\Subcategory;
use App\Support\Months\Month;
use App\Support\Projection\ProjectedCharge;
use App\Support\Projection\Projection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ShowProjectionAction
{
    public const MONTHS = 5;

    public const HISTORY_MONTHS = 3;

    private const DEFERRED_ROW = 'deferred';

    /**
     * The next five months after the current one. The current month is computed too, as
     * the starting point of the accumulated balance.
     *
     * @return array{currentMonth: string, months: list<ProjectionMonthData>, incomes: list<ProjectionRowData>, expenseGroups: list<ProjectionGroupData>, endingInstallments: list<EndingInstallmentData>, historyMonthsCount: int}
     */
    public function handle(CarbonImmutable $today): array
    {
        $current = $today->startOfMonth();
        $months = array_map(fn (int $offset) => $current->addMonthsNoOverflow($offset), range(0, self::MONTHS));
        $opened = array_values(PaymentMonth::whereIn('payment_month', $months)->pluck('payment_month')->all());
        $plans = $this->plans();

        $historyMonths = CardStatement::query()
            ->where('payment_month', '<=', $current)
            ->whereHas('transactions')
            ->distinct()
            ->orderByDesc('payment_month')
            ->limit(self::HISTORY_MONTHS)
            ->pluck('payment_month');

        $expenseCells = Projection::cells(
            $months,
            [...$this->registryExpenses($plans), ...$this->actualExpenses($opened)],
            Projection::averages($this->cardSpendingTotals($historyMonths), $historyMonths->count()),
            $opened,
        );

        [$incomeCharges, $incomeNames] = $this->incomes($opened);
        $incomeCells = Projection::cells($months, $incomeCharges, [], $opened);

        return [
            'currentMonth' => Month::format($current),
            'months' => $this->months($months, $opened, $incomeCells, $expenseCells),
            'incomes' => array_values(collect($incomeCells)
                ->map(fn (array $cells, string $key) => $this->row($key, $incomeNames[$key], null, $cells))
                ->filter(fn (ProjectionRowData $row) => $this->hasAmounts($row))
                ->sortBy('name')
                ->all()),
            'expenseGroups' => $this->groups($expenseCells),
            'endingInstallments' => array_values($plans
                ->filter(fn (InstallmentPlan $plan) => $plan->schedule()->lastMonth()->between($current, $months[self::MONTHS - 1]))
                ->sortBy(fn (InstallmentPlan $plan) => Month::format($plan->schedule()->lastMonth()).$plan->name)
                ->map(fn (InstallmentPlan $plan) => new EndingInstallmentData(
                    id: $plan->id,
                    name: $plan->name,
                    lastMonth: Month::format($plan->schedule()->lastMonth()),
                    installment: "{$plan->installments_count}/{$plan->installments_count}",
                    cents: $plan->installment_cents,
                ))
                ->all()),
            'historyMonthsCount' => $historyMonths->count(),
        ];
    }

    /**
     * Every plan except card plans paid back by someone else: their latest parcel says who.
     *
     * @return Collection<int, InstallmentPlan>
     */
    private function plans(): Collection
    {
        return InstallmentPlan::query()
            ->addSelect(['last_reimbursed_by_id' => CardTransaction::query()
                ->select('reimbursed_by_id')
                ->whereColumn('installment_plan_id', 'installment_plans.id')
                ->orderByDesc('installment_number')
                ->limit(1)])
            ->get()
            ->toBase()
            ->filter(fn (InstallmentPlan $plan) => $plan->getAttribute('last_reimbursed_by_id') === null);
    }

    /**
     * @param  Collection<int, InstallmentPlan>  $plans
     * @return list<ProjectedCharge>
     */
    private function registryExpenses(Collection $plans): array
    {
        $recurring = RecurringBill::query()->where('is_active', true)->with('paymentSource')->get()
            ->map(fn (RecurringBill $bill) => new ProjectedCharge(
                row: self::expenseRow($bill->subcategory_id, $bill->person_id),
                cents: $bill->expected_cents,
                from: $bill->starts_month,
                until: $bill->ends_month,
                isOnCard: $bill->paymentSource->kind === PaymentKind::CreditCard,
            ));

        $installments = $plans->map(fn (InstallmentPlan $plan) => ProjectedCharge::installments(
            self::expenseRow($plan->subcategory_id, $plan->person_id),
            $plan->installment_cents,
            $plan->schedule(),
        ));

        return [...$recurring->all(), ...$installments->all()];
    }

    /**
     * Opened months count what the month screen counts: bills, my own card spending and,
     * as a negative row, what split invoices leave for the next months.
     *
     * @param  list<CarbonImmutable>  $opened
     * @return list<ProjectedCharge>
     */
    private function actualExpenses(array $opened): array
    {
        $bills = Bill::query()->whereIn('payment_month', $opened)->with('installmentPlan')->get()
            ->map(fn (Bill $bill) => ProjectedCharge::actual(
                self::expenseRow($bill->subcategory_id, $bill->person_id),
                $bill->amountCents(),
                $bill->payment_month,
                $bill->installmentPlan?->schedule(),
            ));

        $statements = CardStatement::query()->whereIn('payment_month', $opened)->withSum('transactions', 'amount_cents')->get()->keyBy('id');

        $spending = CardTransaction::query()
            ->whereIn('card_statement_id', $statements->keys())
            ->whereNull('reimbursed_by_id')
            ->selectRaw('card_statement_id, subcategory_id, person_id, sum(amount_cents) as total_cents')
            ->groupBy('card_statement_id', 'subcategory_id', 'person_id')
            ->get()
            ->map(fn (CardTransaction $row) => ProjectedCharge::actual(
                self::expenseRow($row->subcategory_id, $row->person_id),
                (int) $row->getAttribute('total_cents'),
                $statements[$row->card_statement_id]->payment_month,
            ));

        $deferred = $statements
            ->map(fn (CardStatement $statement) => ProjectedCharge::actual(
                self::DEFERRED_ROW,
                -$statement->deferredCents((int) $statement->getAttribute('transactions_sum_amount_cents')),
                $statement->payment_month,
            ))
            ->filter(fn (ProjectedCharge $charge) => $charge->cents !== 0);

        return [...$bills->all(), ...$spending->all(), ...$deferred->values()->all()];
    }

    /**
     * My own card spending per row over the history months, installments out (they are
     * projected as certain from their plans).
     *
     * @param  Collection<int, CarbonImmutable>  $historyMonths
     * @return array<string, int>
     */
    private function cardSpendingTotals(Collection $historyMonths): array
    {
        return CardTransaction::query()
            ->whereHas('statement', fn ($query) => $query->whereIn('payment_month', $historyMonths))
            ->whereNull('installment_plan_id')
            ->whereNull('reimbursed_by_id')
            ->selectRaw('subcategory_id, person_id, sum(amount_cents) as total_cents')
            ->groupBy('subcategory_id', 'person_id')
            ->get()
            ->mapWithKeys(fn (CardTransaction $row) => [self::expenseRow($row->subcategory_id, $row->person_id) => (int) $row->getAttribute('total_cents')])
            ->all();
    }

    /**
     * @param  list<CarbonImmutable>  $opened
     * @return array{0: list<ProjectedCharge>, 1: array<string, string>}
     */
    private function incomes(array $opened): array
    {
        $charges = [];
        $names = [];

        foreach (RecurringIncome::query()->where('is_active', true)->get() as $income) {
            $charges[] = new ProjectedCharge("recurring-{$income->id}", $income->expected_cents, $income->starts_month, $income->ends_month);
            $names["recurring-{$income->id}"] = $income->name;
        }

        foreach (Income::query()->whereIn('payment_month', $opened)->get() as $income) {
            $key = $income->recurring_income_id === null ? "income-{$income->id}" : "recurring-{$income->recurring_income_id}";
            $charges[] = ProjectedCharge::actual($key, $income->amountCents(), $income->payment_month);
            $names[$key] ??= $income->name;
        }

        return [$charges, $names];
    }

    /**
     * @param  list<CarbonImmutable>  $months
     * @param  list<CarbonImmutable>  $opened
     * @param  array<string, array<int, ProjectionCellData>>  $incomeCells
     * @param  array<string, array<int, ProjectionCellData>>  $expenseCells
     * @return list<ProjectionMonthData>
     */
    private function months(array $months, array $opened, array $incomeCells, array $expenseCells): array
    {
        $sum = fn (array $cells, int $index) => array_sum(array_map(fn (array $row) => isset($row[$index]) ? $row[$index]->cents : 0, $cells));
        $accumulated = 0;
        $result = [];

        foreach ($months as $index => $month) {
            $income = $sum($incomeCells, $index);
            $expenses = $sum($expenseCells, $index);
            $accumulated += $income - $expenses;

            if ($index === 0) {
                continue;
            }

            $result[] = new ProjectionMonthData(
                month: Month::format($month),
                isOpen: collect($opened)->contains(fn (CarbonImmutable $opened) => $opened->eq($month)),
                incomeCents: $income,
                expensesCents: $expenses,
                balanceCents: $income - $expenses,
                accumulatedCents: $accumulated,
            );
        }

        return $result;
    }

    /**
     * Expense rows in category blocks, in category order; card spending without a
     * subcategory goes in "Sem categoria", and deferred split invoices come last.
     *
     * @param  array<string, array<int, ProjectionCellData>>  $cells
     * @return list<ProjectionGroupData>
     */
    private function groups(array $cells): array
    {
        $keys = collect($cells)->except(self::DEFERRED_ROW)->keys()->map(fn (string $key) => explode('-', $key));
        $subcategories = Subcategory::query()->whereKey($keys->pluck(0)->filter())->with('category')->get()->keyBy('id');
        $people = Person::query()->whereKey($keys->pluck(1)->filter())->pluck('name', 'id');

        $rows = collect($cells)->except(self::DEFERRED_ROW)
            ->map(function (array $rowCells, string $key) use ($subcategories, $people): array {
                [$subcategoryId, $personId] = explode('-', $key);
                $subcategory = $subcategories->get((int) $subcategoryId);

                return [$subcategory, $this->row($key, $subcategory->name ?? 'Sem categoria', $people->get((int) $personId), $rowCells)];
            })
            ->filter(fn (array $pair) => $this->hasAmounts($pair[1]))
            ->sortBy([fn (array $pair) => $pair[0]->position ?? 0, fn (array $pair) => $pair[1]->personName ?? '']);

        $groups = $rows
            ->filter(fn (array $pair) => $pair[0] !== null)
            ->groupBy(fn (array $pair) => $pair[0]->category_id)
            ->sortBy([fn (Collection $pairs) => $pairs->first()[0]->category->position, fn (Collection $pairs) => $pairs->first()[0]->category_id])
            ->map(function (Collection $pairs): ProjectionGroupData {
                $category = $pairs->first()[0]->category;

                return $this->group("category-{$category->id}", $category->name, $pairs->pluck(1)->all(), $category->icon);
            })
            ->values();

        $uncategorized = $rows->filter(fn (array $pair) => $pair[0] === null)->pluck(1);

        if ($uncategorized->isNotEmpty()) {
            $groups->push($this->group('uncategorized', 'Sem categoria', $uncategorized->all()));
        }

        $deferred = $this->row(self::DEFERRED_ROW, 'Parcelado para os próximos meses', null, $cells[self::DEFERRED_ROW] ?? []);

        if ($this->hasAmounts($deferred)) {
            $groups->push($this->group(self::DEFERRED_ROW, $deferred->name, [$deferred]));
        }

        return array_values($groups->all());
    }

    /**
     * @param  array<ProjectionRowData>  $rows
     */
    private function group(string $key, string $name, array $rows, ?CategoryIcon $icon = null): ProjectionGroupData
    {
        $rows = array_values($rows);

        return new ProjectionGroupData(
            key: $key,
            name: $name,
            icon: $icon,
            rows: $rows,
            totals: array_map(
                fn (int $index) => array_sum(array_map(fn (ProjectionRowData $row) => $row->cells[$index]->cents, $rows)),
                range(0, self::MONTHS - 1),
            ),
        );
    }

    /**
     * Keeps only the projected months (the current month, index 0, is left out).
     *
     * @param  array<int, ProjectionCellData>  $cells
     */
    private function row(string $key, string $name, ?string $personName, array $cells): ProjectionRowData
    {
        return new ProjectionRowData(
            key: $key,
            name: $name,
            personName: $personName,
            cells: array_map(fn (int $index) => $cells[$index] ?? new ProjectionCellData(0, false, null), range(1, self::MONTHS)),
        );
    }

    private function hasAmounts(ProjectionRowData $row): bool
    {
        return collect($row->cells)->contains(fn (ProjectionCellData $cell) => $cell->cents !== 0);
    }

    private static function expenseRow(?int $subcategoryId, ?int $personId): string
    {
        return "{$subcategoryId}-{$personId}";
    }
}
