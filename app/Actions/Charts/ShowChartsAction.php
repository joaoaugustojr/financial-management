<?php

namespace App\Actions\Charts;

use App\Data\Charts\ChartsFilterData;
use App\Data\Charts\ExpensiveItemData;
use App\Data\Charts\SavingData;
use App\Data\Charts\SavingsData;
use App\Data\Charts\SpendingChangeData;
use App\Data\Charts\SpendingComparisonData;
use App\Data\Charts\SpendingMonthData;
use App\Data\Charts\SpendingSeriesData;
use App\Data\Charts\TopCategoryData;
use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\Income;
use App\Models\PaymentMonth;
use App\Models\Subcategory;
use App\Support\Months\Month;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ShowChartsAction
{
    /**
     * The chart palette has five colors (--chart-1 to --chart-5 in brand.css): up to five
     * categories get one each; past that, the biggest four keep theirs and the rest share "Outras".
     */
    private const PALETTE_SIZE = 5;

    private const RISING_SUBCATEGORIES = 3;

    private const EXPENSIVE_ITEMS = 8;

    private const HISTORY_MONTHS = 3;

    private const SAVINGS = 5;

    private const UNCATEGORIZED = 'uncategorized';

    /**
     * The spending curve over the chosen number of opened months up to the selected one
     * (by default the latest opened up to today), that month against the month before, its
     * most expensive bills and card charges, and where it went over its own recent average.
     *
     * @return array{periods: list<int>, period: int, month: string|null, openedMonths: list<string>, months: list<SpendingMonthData>, series: list<SpendingSeriesData>, topCategory: TopCategoryData|null, comparison: SpendingComparisonData|null, expensiveItems: list<ExpensiveItemData>, savings: SavingsData|null}
     */
    public function handle(ChartsFilterData $filter, CarbonImmutable $today): array
    {
        $opened = PaymentMonth::query()->orderByDesc('payment_month')->pluck('payment_month');
        $selected = $opened->first(fn (CarbonImmutable $month) => $filter->month !== null && $month->eq($filter->month))
            ?? $opened->first(fn (CarbonImmutable $month) => $month->lte($today->startOfMonth()));

        $page = [
            'periods' => ChartsFilterData::PERIODS,
            'period' => $filter->period,
            'openedMonths' => array_values($opened->map(Month::format(...))->all()),
        ];

        if ($selected === null) {
            return [...$page, 'month' => null, 'months' => [], 'series' => [], 'topCategory' => null, 'comparison' => null, 'expensiveItems' => [], 'savings' => null];
        }

        // The cards also need the three months before the selected one, whatever the period.
        $loaded = $opened
            ->filter(fn (CarbonImmutable $month) => $month->lte($selected))
            ->take(max($filter->period, self::HISTORY_MONTHS + 1))
            ->reverse()
            ->values();
        $months = $loaded->take(-$filter->period)->values();

        $spending = $this->spendingBySubcategory($loaded);
        $subcategories = Subcategory::query()
            ->whereKey(collect($spending)->flatMap(fn (array $month) => array_keys($month))->unique())
            ->with('category')
            ->get()
            ->keyBy('id');
        $uncategorized = $this->uncategorizedSpending($loaded);
        $byCategory = $loaded
            ->mapWithKeys(fn (CarbonImmutable $month) => [Month::format($month) => $this->byCategory(
                $spending[Month::format($month)] ?? [],
                $uncategorized[Month::format($month)] ?? 0,
                $subcategories,
            )])
            ->all();
        $categories = $subcategories->pluck('category')->keyBy(fn (Category $category) => self::categoryKey($category->id));

        $series = $this->series(array_intersect_key($byCategory, array_flip($months->map(Month::format(...))->all())), $categories);
        $incomes = $this->incomes($months);
        $deferred = CardStatement::deferredCentsByMonth($months);

        return [
            ...$page,
            'month' => Month::format($selected),
            'months' => array_values($months->map(function (CarbonImmutable $month) use ($byCategory, $series, $incomes, $deferred): SpendingMonthData {
                $key = Month::format($month);

                return new SpendingMonthData(
                    month: $key,
                    incomeCents: $incomes[$key] ?? 0,
                    expensesCents: array_sum($byCategory[$key]) - ($deferred[$key] ?? 0),
                    seriesCents: array_map(
                        fn (array $entry) => array_sum(array_intersect_key($byCategory[$key], array_flip($entry['categories']))),
                        $series,
                    ),
                );
            })->all()),
            'series' => array_map(fn (array $entry) => $entry['data'], $series),
            'topCategory' => $this->topCategory($byCategory[Month::format($selected)], $categories),
            'comparison' => $this->comparison($selected, $loaded, $spending, $byCategory, $subcategories, $categories),
            'expensiveItems' => $this->expensiveItems($selected),
            'savings' => $this->savings($selected, $loaded, $spending, $subcategories),
        ];
    }

    /**
     * Bills and my own categorized card spending (third parties out) per month and subcategory.
     *
     * @param  Collection<int, CarbonImmutable>  $months
     * @return array<string, array<int, int>> month ("2027-01") → subcategory id → cents
     */
    private function spendingBySubcategory(Collection $months): array
    {
        $bills = Bill::query()
            ->whereIn('payment_month', $months)
            ->selectRaw('payment_month, subcategory_id, sum('.Bill::AMOUNT_SQL.') as total_cents')
            ->groupBy('payment_month', 'subcategory_id')
            ->get();

        $card = $this->cardSpending($months)
            ->whereNotNull('card_transactions.subcategory_id')
            ->selectRaw('card_statements.payment_month, card_transactions.subcategory_id, sum(card_transactions.amount_cents) as total_cents')
            ->groupBy('card_statements.payment_month', 'card_transactions.subcategory_id')
            ->get();

        $spending = [];

        foreach ([...$bills->all(), ...$card->all()] as $row) {
            $month = self::monthOf($row->getRawOriginal('payment_month'));
            $subcategoryId = (int) $row->getAttribute('subcategory_id');
            $spending[$month][$subcategoryId] = ($spending[$month][$subcategoryId] ?? 0) + (int) $row->getAttribute('total_cents');
        }

        return $spending;
    }

    /**
     * My own card spending not categorized yet: it counts in the month and in "Sem
     * categoria", but belongs to no subcategory.
     *
     * @param  Collection<int, CarbonImmutable>  $months
     * @return array<string, int> month ("2027-01") → cents
     */
    private function uncategorizedSpending(Collection $months): array
    {
        return $this->cardSpending($months)
            ->whereNull('card_transactions.subcategory_id')
            ->selectRaw('card_statements.payment_month, sum(card_transactions.amount_cents) as total_cents')
            ->groupBy('card_statements.payment_month')
            ->get()
            ->mapWithKeys(fn (CardTransaction $row) => [self::monthOf($row->getRawOriginal('payment_month')) => (int) $row->getAttribute('total_cents')])
            ->all();
    }

    /**
     * @param  Collection<int, CarbonImmutable>  $months
     * @return Builder<CardTransaction>
     */
    private function cardSpending(Collection $months): Builder
    {
        return CardTransaction::query()
            ->mine()
            ->join('card_statements', 'card_statements.id', '=', 'card_transactions.card_statement_id')
            ->whereIn('card_statements.payment_month', $months);
    }

    /**
     * @param  array<int, int>  $spending  subcategory id → cents
     * @param  Collection<int, Subcategory>  $subcategories
     * @return array<string, int> category key → cents
     */
    private function byCategory(array $spending, int $uncategorizedCents, Collection $subcategories): array
    {
        $totals = [];

        foreach ($spending as $subcategoryId => $cents) {
            $category = self::categoryKey($subcategories->get($subcategoryId)->category_id);
            $totals[$category] = ($totals[$category] ?? 0) + $cents;
        }

        if ($uncategorizedCents !== 0) {
            $totals[self::UNCATEGORIZED] = $uncategorizedCents;
        }

        return $totals;
    }

    /**
     * Categories ordered by what they cost over the window. Archived categories still
     * count: the history stays right.
     *
     * @param  array<string, array<string, int>>  $byCategory
     * @param  Collection<string, Category>  $categories
     * @return list<array{data: SpendingSeriesData, categories: list<string>}>
     */
    private function series(array $byCategory, Collection $categories): array
    {
        $totals = [];

        foreach ($byCategory as $month) {
            foreach ($month as $key => $cents) {
                $totals[$key] = ($totals[$key] ?? 0) + $cents;
            }
        }

        arsort($totals);
        $ranked = array_map(strval(...), array_keys(array_filter($totals)));
        $named = count($ranked) <= self::PALETTE_SIZE ? $ranked : array_slice($ranked, 0, self::PALETTE_SIZE - 1);

        $series = array_map(fn (string $key) => [
            'data' => new SpendingSeriesData($key, self::categoryName($key, $categories)),
            'categories' => [$key],
        ], $named);

        if (count($named) < count($ranked)) {
            $series[] = [
                'data' => new SpendingSeriesData('others', 'Outras'),
                'categories' => array_slice($ranked, count($named)),
            ];
        }

        return $series;
    }

    /**
     * @param  array<string, int>  $spending  category key → cents
     * @param  Collection<string, Category>  $categories
     */
    private function topCategory(array $spending, Collection $categories): ?TopCategoryData
    {
        arsort($spending);
        $key = array_key_first(array_filter($spending));

        return $key === null ? null : new TopCategoryData(self::categoryName((string) $key, $categories), $spending[$key]);
    }

    /**
     * Only when the month before is open too; otherwise there is nothing real to compare with.
     *
     * @param  Collection<int, CarbonImmutable>  $months
     * @param  array<string, array<int, int>>  $spending
     * @param  array<string, array<string, int>>  $byCategory
     * @param  Collection<int, Subcategory>  $subcategories
     * @param  Collection<string, Category>  $categories
     */
    private function comparison(CarbonImmutable $selected, Collection $months, array $spending, array $byCategory, Collection $subcategories, Collection $categories): ?SpendingComparisonData
    {
        $previous = $selected->subMonthNoOverflow();

        if (! $months->contains(fn (CarbonImmutable $month) => $month->eq($previous))) {
            return null;
        }

        [$month, $previousMonth] = [Month::format($selected), Month::format($previous)];
        $changes = fn (array $now, array $before, callable $describe) => collect(array_unique([...array_keys($now), ...array_keys($before)]))
            ->mapWithKeys(fn (string|int $key) => [$key => $describe($key, $now[$key] ?? 0, $before[$key] ?? 0)]);

        $categoryChanges = $changes(
            $byCategory[$month],
            $byCategory[$previousMonth],
            fn (string $key, int $now, int $before) => new SpendingChangeData($key, self::categoryName($key, $categories), null, $now, $before),
        )->sortBy(fn (SpendingChangeData $change) => [$categories->get($change->key)->position ?? PHP_INT_MAX, $change->key]);

        $subcategoryChanges = $changes(
            $spending[$month] ?? [],
            $spending[$previousMonth] ?? [],
            fn (int $id, int $now, int $before) => new SpendingChangeData(self::subcategoryKey($id), $subcategories->get($id)->name, $subcategories->get($id)->category->name, $now, $before),
        );

        $subcategoriesByCategory = $subcategoryChanges
            ->sortBy(fn (SpendingChangeData $change, int $id) => [$subcategories->get($id)->position, $id])
            ->groupBy(fn (SpendingChangeData $change, int $id) => self::categoryKey($subcategories->get($id)->category_id))
            ->map(fn ($group) => $group->values()->all());

        $risingSubcategories = $subcategoryChanges
            ->filter(fn (SpendingChangeData $change) => $change->currentCents > $change->previousCents)
            ->sortByDesc(fn (SpendingChangeData $change) => $change->currentCents - $change->previousCents)
            ->take(self::RISING_SUBCATEGORIES);

        return new SpendingComparisonData(
            previousMonth: $previousMonth,
            categories: array_values($categoryChanges->all()),
            risingSubcategories: array_values($risingSubcategories->all()),
            subcategoriesByCategory: $subcategoriesByCategory->all(),
        );
    }

    /**
     * Subcategories above their average over the up to three opened months before the
     * selected one. The average divides by the number of those months, so a subcategory
     * missing from one of them counts it as zero.
     *
     * @param  Collection<int, CarbonImmutable>  $months
     * @param  array<string, array<int, int>>  $spending
     * @param  Collection<int, Subcategory>  $subcategories
     */
    private function savings(CarbonImmutable $selected, Collection $months, array $spending, Collection $subcategories): ?SavingsData
    {
        $history = $months->slice(0, -1)->take(-self::HISTORY_MONTHS)->map(Month::format(...));

        if ($history->isEmpty()) {
            return null;
        }

        $month = Month::format($selected);
        $items = collect($spending[$month] ?? [])
            ->map(function (int $cents, int $id) use ($history, $spending, $subcategories): SavingData {
                $subcategory = $subcategories->get($id);
                $total = $history->sum(fn (string $previous) => $spending[$previous][$id] ?? 0);

                return new SavingData(self::subcategoryKey($id), $subcategory->name, $subcategory->category->name, $cents, (int) round($total / $history->count()));
            })
            ->filter(fn (SavingData $item) => $item->currentCents > $item->averageCents)
            ->sortByDesc(fn (SavingData $item) => $item->currentCents - $item->averageCents)
            ->take(self::SAVINGS);

        return new SavingsData($history->count(), array_values($items->all()));
    }

    /**
     * Each bill and each of my own card charges counts on its own: an installment counts
     * as the parcel paid in the month.
     *
     * @return list<ExpensiveItemData>
     */
    private function expensiveItems(CarbonImmutable $month): array
    {
        $bills = Bill::query()
            ->where('payment_month', $month)
            ->with('subcategory')
            ->orderByRaw(Bill::AMOUNT_SQL.' desc')
            ->limit(self::EXPENSIVE_ITEMS)
            ->get()
            ->map(fn (Bill $bill) => new ExpensiveItemData("bill-{$bill->id}", $bill->name, $bill->subcategory->name, false, $bill->amountCents()));

        $charges = CardTransaction::query()
            ->mine()
            ->whereHas('statement', fn ($query) => $query->where('payment_month', $month))
            ->with('subcategory')
            ->orderByDesc('amount_cents')
            ->limit(self::EXPENSIVE_ITEMS)
            ->get()
            ->map(fn (CardTransaction $charge) => new ExpensiveItemData("card-transaction-{$charge->id}", $charge->description, $charge->subcategory->name ?? 'Sem categoria', true, $charge->amount_cents));

        return array_values($bills->toBase()->concat($charges->toBase())
            ->sortByDesc('cents')
            ->take(self::EXPENSIVE_ITEMS)
            ->all());
    }

    /**
     * @param  Collection<int, CarbonImmutable>  $months
     * @return array<string, int> month ("2027-01") → cents
     */
    private function incomes(Collection $months): array
    {
        return Income::query()
            ->whereIn('payment_month', $months)
            ->selectRaw('payment_month, sum('.Income::AMOUNT_SQL.') as total_cents')
            ->groupBy('payment_month')
            ->get()
            ->mapWithKeys(fn (Income $row) => [Month::format($row->payment_month) => (int) $row->getAttribute('total_cents')])
            ->all();
    }

    /**
     * @param  Collection<string, Category>  $categories
     */
    private static function categoryName(string $key, Collection $categories): string
    {
        return $key === self::UNCATEGORIZED ? 'Sem categoria' : $categories->get($key)->name;
    }

    private static function categoryKey(int $id): string
    {
        return "category-{$id}";
    }

    private static function subcategoryKey(int $id): string
    {
        return "subcategory-{$id}";
    }

    private static function monthOf(string $date): string
    {
        return Month::format(CarbonImmutable::parse($date));
    }
}
