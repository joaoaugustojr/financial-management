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
    private const MONTHS = 5;

    private const HISTORY_MONTHS = 3;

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
        $window = array_slice($months, 1, preserve_keys: true);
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
            'months' => $this->months($months, $window, $opened, $incomeCells, $expenseCells),
            'incomes' => array_values(collect($incomeCells)
                ->map(fn (array $cells, string $key) => $this->row($key, $incomeNames[$key], null, $cells, $window))
                ->filter(fn (ProjectionRowData $row) => $this->hasAmounts($row))
                ->sortBy('name')
                ->all()),
            'expenseGroups' => $this->groups($expenseCells, $window),
            'endingInstallments' => array_values($plans
                ->filter(fn (InstallmentPlan $plan) => $plan->schedule()->lastMonth()->between($current, $months[self::MONTHS - 1]))
                ->sortBy(fn (InstallmentPlan $plan) => Month::format($plan->schedule()->lastMonth()).$plan->name)
                ->map(fn (InstallmentPlan $plan) => new EndingInstallmentData(
                    id: $plan->id,
                    name: $plan->name,
                    lastMonth: Month::format($plan->schedule()->lastMonth()),
                    installment: (string) $plan->schedule()->labelIn($plan->schedule()->lastMonth()),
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
     * Opened months count what the month screen counts: bills and my own card spending.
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

        $spending = CardTransaction::query()
            ->mine()
            ->join('card_statements', 'card_statements.id', '=', 'card_transactions.card_statement_id')
            ->whereIn('card_statements.payment_month', $opened)
            ->selectRaw('card_statements.payment_month, card_transactions.subcategory_id, card_transactions.person_id, sum(card_transactions.amount_cents) as total_cents')
            ->groupBy('card_statements.payment_month', 'card_transactions.subcategory_id', 'card_transactions.person_id')
            ->get()
            ->map(fn (CardTransaction $row) => ProjectedCharge::actual(
                self::expenseRow($row->subcategory_id, $row->person_id),
                (int) $row->getAttribute('total_cents'),
                CarbonImmutable::parse($row->getAttribute('payment_month')),
            ));

        return [...$bills->all(), ...$spending->all()];
    }

    /**
     * @param  list<CarbonImmutable>  $opened
     * @return array<string, int> month ("2027-01") → cents split invoices leave for the next months
     */
    private function deferredByMonth(array $opened): array
    {
        return CardStatement::query()
            ->whereIn('payment_month', $opened)
            ->whereNotNull('down_payment_cents')
            ->withSum('transactions', 'amount_cents')
            ->get()
            ->groupBy(fn (CardStatement $statement) => Month::format($statement->payment_month))
            ->map(fn (Collection $statements) => (int) $statements->sum(
                fn (CardStatement $statement) => $statement->deferredCents((int) $statement->getAttribute('transactions_sum_amount_cents')),
            ))
            ->all();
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
            ->mine()
            ->whereHas('statement', fn ($query) => $query->whereIn('payment_month', $historyMonths))
            ->whereNull('installment_plan_id')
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
     * @param  list<CarbonImmutable>  $months  the current month first, then the window
     * @param  array<int, CarbonImmutable>  $window
     * @param  list<CarbonImmutable>  $opened
     * @param  array<string, array<int, ProjectionCellData>>  $incomeCells
     * @param  array<string, array<int, ProjectionCellData>>  $expenseCells
     * @return list<ProjectionMonthData>
     */
    private function months(array $months, array $window, array $opened, array $incomeCells, array $expenseCells): array
    {
        $deferred = $this->deferredByMonth($opened);
        $total = fn (array $cells, int $index) => array_sum(array_map(fn (array $row) => isset($row[$index]) ? $row[$index]->cents : 0, $cells));
        $deferredIn = fn (int $index) => $deferred[Month::format($months[$index])] ?? 0;
        $expenses = fn (int $index) => $total($expenseCells, $index) - $deferredIn($index);
        $accumulated = $total($incomeCells, 0) - $expenses(0);
        $result = [];

        foreach ($window as $index => $month) {
            $income = $total($incomeCells, $index);
            $balance = $income - $expenses($index);
            $accumulated += $balance;

            $result[] = new ProjectionMonthData(
                month: Month::format($month),
                isOpen: collect($opened)->contains(fn (CarbonImmutable $opened) => $opened->eq($month)),
                incomeCents: $income,
                deferredCents: $deferredIn($index),
                expensesCents: $expenses($index),
                balanceCents: $balance,
                accumulatedCents: $accumulated,
            );
        }

        return $result;
    }

    /**
     * Expense rows in category blocks, in category order; card spending without a
     * subcategory goes in a last "Sem categoria" block.
     *
     * @param  array<string, array<int, ProjectionCellData>>  $cells
     * @param  array<int, CarbonImmutable>  $window
     * @return list<ProjectionGroupData>
     */
    private function groups(array $cells, array $window): array
    {
        $ids = collect($cells)->keys()->map(fn (string $key) => self::expenseRowIds($key));
        $subcategories = Subcategory::query()->whereKey($ids->pluck(0)->filter())->with('category')->get()->keyBy('id');
        $people = Person::query()->whereKey($ids->pluck(1)->filter())->pluck('name', 'id');

        $rows = collect($cells)
            ->map(function (array $rowCells, string $key) use ($subcategories, $people, $window): array {
                [$subcategoryId, $personId] = self::expenseRowIds($key);
                $subcategory = $subcategories->get($subcategoryId);

                return [$subcategory, $this->row($key, $subcategory->name ?? 'Sem categoria', $people->get($personId), $rowCells, $window)];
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
                fn (int $column) => array_sum(array_map(fn (ProjectionRowData $row) => $row->cells[$column]->cents, $rows)),
                array_keys($rows[0]->cells),
            ),
        );
    }

    /**
     * @param  array<int, ProjectionCellData>  $cells
     * @param  array<int, CarbonImmutable>  $window
     */
    private function row(string $key, string $name, ?string $personName, array $cells, array $window): ProjectionRowData
    {
        return new ProjectionRowData(
            key: $key,
            name: $name,
            personName: $personName,
            cells: array_map(fn (int $index) => $cells[$index] ?? new ProjectionCellData(0, false, null), array_keys($window)),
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

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private static function expenseRowIds(string $row): array
    {
        [$subcategoryId, $personId] = explode('-', $row, 2);

        return [$subcategoryId === '' ? null : (int) $subcategoryId, $personId === '' ? null : (int) $personId];
    }
}
