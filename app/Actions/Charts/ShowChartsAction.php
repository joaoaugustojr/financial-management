<?php

namespace App\Actions\Charts;

use App\Data\Charts\SpendingMonthData;
use App\Data\Charts\SpendingSeriesData;
use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\Income;
use App\Models\PaymentMonth;
use App\Support\Months\Month;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ShowChartsAction
{
    private const MONTHS = 6;

    /**
     * The chart palette has five colors: the biggest categories get four, the rest share "Outras".
     */
    private const NAMED_SERIES = 4;

    /**
     * The spending curve over the last six opened months up to the current one.
     *
     * @return array{months: list<SpendingMonthData>, series: list<SpendingSeriesData>}
     */
    public function handle(CarbonImmutable $today): array
    {
        $months = PaymentMonth::query()
            ->where('payment_month', '<=', $today->startOfMonth())
            ->orderByDesc('payment_month')
            ->limit(self::MONTHS)
            ->pluck('payment_month')
            ->reverse()
            ->values();

        $spending = $this->spendingByCategory($months);
        $series = $this->series($spending);
        $incomes = $this->incomes($months);
        $deferred = CardStatement::deferredCentsByMonth($months);

        return [
            'months' => array_values($months->map(function (CarbonImmutable $month) use ($spending, $series, $incomes, $deferred): SpendingMonthData {
                $key = Month::format($month);
                $categories = $spending[$key] ?? [];

                return new SpendingMonthData(
                    month: $key,
                    incomeCents: $incomes[$key] ?? 0,
                    expensesCents: array_sum($categories) - ($deferred[$key] ?? 0),
                    seriesCents: array_map(
                        fn (array $entry) => array_sum(array_intersect_key($categories, array_flip($entry['categories']))),
                        $series,
                    ),
                );
            })->all()),
            'series' => array_map(fn (array $entry) => $entry['data'], $series),
        ];
    }

    /**
     * Bills and my own card spending (third parties out) per month and category; card
     * spending without a subcategory goes under the "uncategorized" key.
     *
     * @param  Collection<int, CarbonImmutable>  $months
     * @return array<string, array<string, int>> month ("2027-01") → category key → cents
     */
    private function spendingByCategory(Collection $months): array
    {
        $bills = Bill::query()
            ->join('subcategories', 'subcategories.id', '=', 'bills.subcategory_id')
            ->whereIn('bills.payment_month', $months)
            ->selectRaw('bills.payment_month, subcategories.category_id, sum(coalesce(bills.paid_cents, bills.expected_cents)) as total_cents')
            ->groupBy('bills.payment_month', 'subcategories.category_id')
            ->get();

        $card = CardTransaction::query()
            ->mine()
            ->join('card_statements', 'card_statements.id', '=', 'card_transactions.card_statement_id')
            ->leftJoin('subcategories', 'subcategories.id', '=', 'card_transactions.subcategory_id')
            ->whereIn('card_statements.payment_month', $months)
            ->selectRaw('card_statements.payment_month, subcategories.category_id, sum(card_transactions.amount_cents) as total_cents')
            ->groupBy('card_statements.payment_month', 'subcategories.category_id')
            ->get();

        $spending = [];

        foreach ([...$bills->all(), ...$card->all()] as $row) {
            $month = Month::format(CarbonImmutable::parse($row->getRawOriginal('payment_month')));
            $category = self::categoryKey($row->getAttribute('category_id'));
            $spending[$month][$category] = ($spending[$month][$category] ?? 0) + (int) $row->getAttribute('total_cents');
        }

        return $spending;
    }

    /**
     * Categories ordered by what they cost over the window; past the named ones, the rest
     * share one "Outras" series. Archived categories still count: the history stays right.
     *
     * @param  array<string, array<string, int>>  $spending
     * @return list<array{data: SpendingSeriesData, categories: list<string>}>
     */
    private function series(array $spending): array
    {
        $totals = [];

        foreach ($spending as $categories) {
            foreach ($categories as $key => $cents) {
                $totals[$key] = ($totals[$key] ?? 0) + $cents;
            }
        }

        arsort($totals);
        $ranked = array_map(strval(...), array_keys(array_filter($totals)));
        $named = count($ranked) > self::NAMED_SERIES + 1 ? array_slice($ranked, 0, self::NAMED_SERIES) : $ranked;
        $names = Category::query()
            ->whereKey(array_filter(array_map(self::categoryId(...), $named)))
            ->pluck('name', 'id');

        $series = array_map(fn (string $key) => [
            'data' => new SpendingSeriesData($key, $key === 'uncategorized' ? 'Sem categoria' : (string) $names->get(self::categoryId($key))),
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

    private static function categoryKey(?int $categoryId): string
    {
        return $categoryId === null ? 'uncategorized' : "category-{$categoryId}";
    }

    private static function categoryId(string $key): ?int
    {
        return $key === 'uncategorized' ? null : (int) substr($key, strlen('category-'));
    }
}
