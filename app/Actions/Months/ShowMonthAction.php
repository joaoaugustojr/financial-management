<?php

namespace App\Actions\Months;

use App\Data\CardStatements\CardStatementData;
use App\Data\CardStatements\ThirdPartyShareData;
use App\Data\Months\BillData;
use App\Data\Months\CardSpendingData;
use App\Data\Months\CardSpendingTransactionData;
use App\Data\Months\ExpenseGroupData;
use App\Data\Months\IncomeData;
use App\Data\Months\MonthSummaryData;
use App\Enums\CategoryIcon;
use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\Income;
use App\Models\PaymentMonth;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ShowMonthAction
{
    /**
     * Everything the month screen shows. A month not opened yet comes back empty.
     *
     * @return array{isOpen: bool, bills: list<BillData>, expenseGroups: list<ExpenseGroupData>, incomes: list<IncomeData>, statements: list<CardStatementData>, summary: MonthSummaryData}
     */
    public function handle(CarbonImmutable $month, CarbonImmutable $today): array
    {
        $bills = Bill::query()
            ->where('payment_month', $month)
            ->withClassification()
            ->with('installmentPlan')
            ->orderBy('due_date')
            ->orderBy('name')
            ->get();

        $spending = CardTransaction::query()
            ->whereHas('statement', fn ($query) => $query->where('payment_month', $month))
            ->whereNull('reimbursed_by_id')
            ->selectRaw('card_statement_id, subcategory_id, person_id, sum(amount_cents) as total_cents, count(*) as transactions_count')
            ->groupBy('card_statement_id', 'subcategory_id', 'person_id')
            ->get()
            ->load(['statement.paymentSource', 'subcategory.category', 'person']);

        $incomes = Income::query()
            ->where('payment_month', $month)
            ->orderByRaw('expected_on IS NULL, expected_on')
            ->orderBy('name')
            ->get()
            ->map(IncomeData::fromModel(...));

        $transactions = CardTransaction::query()
            ->whereHas('statement', fn ($query) => $query->where('payment_month', $month))
            ->whereNull('reimbursed_by_id')
            ->orderByDesc('posted_on')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (CardTransaction $transaction) => CardSpendingData::keyOf($transaction))
            ->map(fn ($group) => array_values($group->map(CardSpendingTransactionData::fromModel(...))->all()));

        $statements = $this->statements($month, $today);
        $groups = $this->groups($bills, $spending, $transactions->all(), $today);

        return [
            'isOpen' => PaymentMonth::where('payment_month', $month)->exists(),
            'bills' => array_values($bills->map(fn (Bill $bill) => BillData::fromModel($bill, $today))->all()),
            'expenseGroups' => $groups,
            'incomes' => array_values($incomes->all()),
            'statements' => $statements,
            'summary' => MonthSummaryData::fromRows($groups, $statements, $incomes),
        ];
    }

    /**
     * @return list<CardStatementData>
     */
    private function statements(CarbonImmutable $month, CarbonImmutable $today): array
    {
        $statements = CardStatement::query()->where('payment_month', $month)->withTotals()->get();

        $shares = CardTransaction::query()
            ->whereIn('card_statement_id', $statements->modelKeys())
            ->whereNotNull('reimbursed_by_id')
            ->selectRaw('card_statement_id, reimbursed_by_id, sum(amount_cents) as total_cents, count(*) as transactions_count')
            ->groupBy('card_statement_id', 'reimbursed_by_id')
            ->get()
            ->load('reimbursedBy')
            ->sortBy(fn (CardTransaction $row) => $row->reimbursedBy?->name)
            ->groupBy('card_statement_id');

        return array_values($statements
            ->sortBy(fn (CardStatement $statement) => $statement->paymentSource->name)
            ->map(fn (CardStatement $statement) => CardStatementData::fromModel($statement, $today, array_values(
                ($shares->get($statement->id) ?? collect())->map(fn (CardTransaction $row) => new ThirdPartyShareData(
                    personName: (string) $row->reimbursedBy?->name,
                    totalCents: (int) $row->getAttribute('total_cents'),
                    transactionsCount: (int) $row->getAttribute('transactions_count'),
                ))->all(),
            )))
            ->all());
    }

    /**
     * Bills and card spending in category blocks, in category order, with card spending
     * that has no subcategory yet in a last "Sem categoria" block.
     *
     * @param  Collection<int, Bill>  $bills
     * @param  Collection<int, CardTransaction>  $spending
     * @param  array<string, list<CardSpendingTransactionData>>  $transactions
     * @return list<ExpenseGroupData>
     */
    private function groups(Collection $bills, Collection $spending, array $transactions, CarbonImmutable $today): array
    {
        $categoryIds = $bills->toBase()->map(fn (Bill $bill) => $bill->subcategory->category_id)
            ->concat($spending->map(fn (CardTransaction $row) => $row->subcategory?->category_id))
            ->filter()
            ->unique();
        $categories = Category::whereKey($categoryIds)->orderBy('position')->orderBy('id')->get();

        $groups = $categories->map(function (Category $category) use ($bills, $spending, $transactions, $today): ExpenseGroupData {
            $categoryBills = $bills->filter(fn (Bill $bill) => $bill->subcategory->category_id === $category->id);
            $categorySpending = $spending->filter(fn (CardTransaction $row) => $row->subcategory?->category_id === $category->id)
                ->sortBy(fn (CardTransaction $row) => [$row->subcategory?->position, $row->statement->paymentSource->name, $row->person->name ?? ''], SORT_REGULAR);

            return $this->group("category-{$category->id}", $category->name, $category->icon, $categoryBills, $categorySpending, $transactions, $today);
        });

        $uncategorized = $spending->filter(fn (CardTransaction $row) => $row->subcategory_id === null);

        if ($uncategorized->isNotEmpty()) {
            $groups->push($this->group('uncategorized', 'Sem categoria', null, collect(), $uncategorized, $transactions, $today));
        }

        return array_values($groups->all());
    }

    /**
     * @param  Collection<int, Bill>  $bills
     * @param  Collection<int, CardTransaction>  $spending
     * @param  array<string, list<CardSpendingTransactionData>>  $transactions
     */
    private function group(string $key, string $name, ?CategoryIcon $icon, Collection $bills, Collection $spending, array $transactions, CarbonImmutable $today): ExpenseGroupData
    {
        $billData = $bills->map(fn (Bill $bill) => BillData::fromModel($bill, $today));
        $spendingData = $spending->map(fn (CardTransaction $row) => CardSpendingData::fromAggregate($row, $transactions[CardSpendingData::keyOf($row)] ?? [], $today));

        return new ExpenseGroupData(
            key: $key,
            name: $name,
            icon: $icon,
            bills: array_values($billData->all()),
            cardSpending: array_values($spendingData->all()),
            totalCents: (int) $billData->sum('amountCents') + (int) $spendingData->sum('totalCents'),
        );
    }
}
