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
use Illuminate\Support\Collection;

class ShowChartsAction
{
    /**
     * The chart palette has five colors: the biggest categories get four, the rest share "Outras".
     */
    private const NAMED_SERIES = 4;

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
     * @return array{period: int, month: string|null, openedMonths: list<string>, months: list<SpendingMonthData>, series: list<SpendingSeriesData>, topCategory: TopCategoryData|null, comparison: SpendingComparisonData|null, expensiveItems: list<ExpensiveItemData>, savings: SavingsData|null}
     */
    public function handle(ChartsFilterData $filter, CarbonImmutable $today): array
    {
        $opened = PaymentMonth::query()->orderByDesc('payment_month')->pluck('payment_month');
        $selected = $opened->first(fn (CarbonImmutable $month) => $filter->month !== null && $month->eq($filter->month))
            ?? $opened->first(fn (CarbonImmutable $month) => $month->lte($today->startOfMonth()));

        // The cards also need the three months before the selected one, whatever the period.
        $loaded = $selected === null ? collect() : $opened
            ->filter(fn (CarbonImmutable $month) => $month->lte($selected))
            ->take(max($filter->period, self::HISTORY_MONTHS + 1))
            ->reverse()
            ->values();
        $months = $loaded->take(-$filter->period)->values();

        $spending = $this->spendingBySubcategory($loaded);
        $subcategories = Subcategory::query()
            ->whereKey(collect($spending)->flatMap(fn (array $month) => array_keys($month))->unique()->reject(fn (string $key) => $key === self::UNCATEGORIZED)->map(self::id(...)))
            ->with('category')
            ->get()
            ->keyBy(fn (Subcategory $subcategory) => self::subcategoryKey($subcategory->id));
        $byCategory = array_map(fn (array $month) => $this->byCategory($month, $subcategories), $spending);
        $categories = $subcategories->pluck('category')->keyBy(fn (Category $category) => self::categoryKey($category->id));

        $series = $this->series(array_intersect_key($byCategory, array_flip($months->map(Month::format(...))->all())), $categories);
        $incomes = $this->incomes($months);
        $deferred = CardStatement::deferredCentsByMonth($months);

        return [
            'period' => $filter->period,
            'month' => $selected === null ? null : Month::format($selected),
            'openedMonths' => array_values($opened->map(Month::format(...))->all()),
            'months' => array_values($months->map(function (CarbonImmutable $month) use ($byCategory, $series, $incomes, $deferred): SpendingMonthData {
                $key = Month::format($month);
                $monthCategories = $byCategory[$key] ?? [];

                return new SpendingMonthData(
                    month: $key,
                    incomeCents: $incomes[$key] ?? 0,
                    expensesCents: array_sum($monthCategories) - ($deferred[$key] ?? 0),
                    seriesCents: array_map(
                        fn (array $entry) => array_sum(array_intersect_key($monthCategories, array_flip($entry['categories']))),
                        $series,
                    ),
                );
            })->all()),
            'series' => array_map(fn (array $entry) => $entry['data'], $series),
            'topCategory' => $selected === null ? null : $this->topCategory($byCategory[Month::format($selected)] ?? [], $categories),
            'comparison' => $this->comparison($loaded, $spending, $byCategory, $subcategories, $categories),
            'expensiveItems' => $months->isEmpty() ? [] : $this->expensiveItems($months->last()),
            'savings' => $this->savings($loaded, $spending, $subcategories),
        ];
    }

    /**
     * Bills and my own card spending (third parties out) per month and subcategory; card
     * spending without a subcategory goes under the "uncategorized" key.
     *
     * @param  Collection<int, CarbonImmutable>  $months
     * @return array<string, array<string, int>> month ("2027-01") → subcategory key → cents
     */
    private function spendingBySubcategory(Collection $months): array
    {
        $bills = Bill::query()
            ->whereIn('payment_month', $months)
            ->selectRaw('payment_month, subcategory_id, sum(coalesce(paid_cents, expected_cents)) as total_cents')
            ->groupBy('payment_month', 'subcategory_id')
            ->get();

        $card = CardTransaction::query()
            ->mine()
            ->join('card_statements', 'card_statements.id', '=', 'card_transactions.card_statement_id')
            ->whereIn('card_statements.payment_month', $months)
            ->selectRaw('card_statements.payment_month, card_transactions.subcategory_id, sum(card_transactions.amount_cents) as total_cents')
            ->groupBy('card_statements.payment_month', 'card_transactions.subcategory_id')
            ->get();

        $spending = [];

        foreach ([...$bills->all(), ...$card->all()] as $row) {
            $month = Month::format(CarbonImmutable::parse($row->getRawOriginal('payment_month')));
            $subcategoryId = $row->getAttribute('subcategory_id');
            $key = $subcategoryId === null ? self::UNCATEGORIZED : self::subcategoryKey($subcategoryId);
            $spending[$month][$key] = ($spending[$month][$key] ?? 0) + (int) $row->getAttribute('total_cents');
        }

        return $spending;
    }

    /**
     * @param  array<string, int>  $spending  subcategory key → cents
     * @param  Collection<string, Subcategory>  $subcategories
     * @return array<string, int> category key → cents
     */
    private function byCategory(array $spending, Collection $subcategories): array
    {
        $totals = [];

        foreach ($spending as $key => $cents) {
            $category = $key === self::UNCATEGORIZED ? self::UNCATEGORIZED : self::categoryKey($subcategories->get($key)->category_id);
            $totals[$category] = ($totals[$category] ?? 0) + $cents;
        }

        return $totals;
    }

    /**
     * Categories ordered by what they cost over the window; past the named ones, the rest
     * share one "Outras" series. Archived categories still count: the history stays right.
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
        $named = count($ranked) > self::NAMED_SERIES + 1 ? array_slice($ranked, 0, self::NAMED_SERIES) : $ranked;

        $series = array_map(fn (string $key) => [
            'data' => new SpendingSeriesData($key, self::categoryName($key, $categories)),
            'categories' => [$key],
        ], $named);

        if (count($named) < count($ranked)) {
            $series[] = [
                'data' => new SpendingSeriesData('others', 'Outras'),
                'categories' => array_slice($ranked, self::NAMED_SERIES),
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
     * Only when the month before the latest one is open too; otherwise there is nothing
     * real to compare with.
     *
     * @param  Collection<int, CarbonImmutable>  $months
     * @param  array<string, array<string, int>>  $spending
     * @param  array<string, array<string, int>>  $byCategory
     * @param  Collection<string, Subcategory>  $subcategories
     * @param  Collection<string, Category>  $categories
     */
    private function comparison(Collection $months, array $spending, array $byCategory, Collection $subcategories, Collection $categories): ?SpendingComparisonData
    {
        $current = $months->last();
        $previous = $current?->subMonthNoOverflow();

        if ($previous === null || ! $months->contains(fn (CarbonImmutable $month) => $month->eq($previous))) {
            return null;
        }

        [$month, $previousMonth] = [Month::format($current), Month::format($previous)];
        $changes = fn (array $now, array $before, callable $describe) => array_map(
            fn (string $key) => $describe($key, $now[$key] ?? 0, $before[$key] ?? 0),
            array_values(array_unique([...array_keys($now), ...array_keys($before)])),
        );

        $categoryChanges = collect($changes(
            $byCategory[$month] ?? [],
            $byCategory[$previousMonth] ?? [],
            fn (string $key, int $now, int $before) => new SpendingChangeData($key, self::categoryName($key, $categories), null, $now, $before),
        ))->sortBy(fn (SpendingChangeData $change) => [$categories->get($change->key)->position ?? PHP_INT_MAX, $change->key]);

        $risingSubcategories = collect($changes(
            array_diff_key($spending[$month] ?? [], [self::UNCATEGORIZED => 0]),
            array_diff_key($spending[$previousMonth] ?? [], [self::UNCATEGORIZED => 0]),
            fn (string $key, int $now, int $before) => new SpendingChangeData($key, $subcategories->get($key)->name, $subcategories->get($key)->category->name, $now, $before),
        ))
            ->filter(fn (SpendingChangeData $change) => $change->currentCents > $change->previousCents)
            ->sortByDesc(fn (SpendingChangeData $change) => $change->currentCents - $change->previousCents)
            ->take(self::RISING_SUBCATEGORIES);

        return new SpendingComparisonData(
            month: $month,
            previousMonth: $previousMonth,
            categories: array_values($categoryChanges->all()),
            risingSubcategories: array_values($risingSubcategories->all()),
        );
    }

    /**
     * Subcategories above their average over the up to three opened months before the
     * latest one. The average divides by the number of those months, so a subcategory
     * missing from one of them counts it as zero.
     *
     * @param  Collection<int, CarbonImmutable>  $months
     * @param  array<string, array<string, int>>  $spending
     * @param  Collection<string, Subcategory>  $subcategories
     */
    private function savings(Collection $months, array $spending, Collection $subcategories): ?SavingsData
    {
        $history = $months->slice(0, -1)->take(-self::HISTORY_MONTHS)->map(Month::format(...));

        if ($history->isEmpty()) {
            return null;
        }

        $month = Month::format($months->last());
        $items = collect(array_diff_key($spending[$month] ?? [], [self::UNCATEGORIZED => 0]))
            ->map(function (int $cents, string $key) use ($history, $spending, $subcategories): SavingData {
                $subcategory = $subcategories->get($key);
                $total = $history->sum(fn (string $previous) => $spending[$previous][$key] ?? 0);

                return new SavingData($key, $subcategory->name, $subcategory->category->name, $cents, (int) round($total / $history->count()));
            })
            ->filter(fn (SavingData $item) => $item->currentCents > $item->averageCents)
            ->sortByDesc(fn (SavingData $item) => $item->currentCents - $item->averageCents)
            ->take(self::SAVINGS);

        return new SavingsData($month, $history->count(), array_values($items->all()));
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
            ->orderByRaw('coalesce(paid_cents, expected_cents) desc')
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
            ->map(fn (CardTransaction $charge) => new ExpensiveItemData("card-transaction-{$charge->id}", $charge->description, $charge->subcategory?->name, true, $charge->amount_cents));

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
            ->selectRaw('payment_month, sum(coalesce(received_cents, expected_cents)) as total_cents')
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

    private static function id(string $key): int
    {
        return (int) substr($key, strrpos($key, '-') + 1);
    }
}
