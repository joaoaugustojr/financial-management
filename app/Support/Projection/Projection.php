<?php

namespace App\Support\Projection;

use App\Data\Projection\ProjectionCellData;
use Carbon\CarbonImmutable;

/**
 * The projection grid: rows × months, computed on the fly. A month already opened shows
 * only its real amounts; any other month shows the registry (certain) plus the card
 * spending average (estimated).
 */
final class Projection
{
    /**
     * @param  list<CarbonImmutable>  $months
     * @param  list<ProjectedCharge>  $charges
     * @param  array<string, int>  $averages  average monthly card spending per row, installments out
     * @param  list<CarbonImmutable>  $openedMonths
     * @return array<string, array<int, ProjectionCellData>> row → month index → cell
     */
    public static function cells(array $months, array $charges, array $averages = [], array $openedMonths = []): array
    {
        $cells = [];

        foreach ($months as $index => $month) {
            $isOpened = collect($openedMonths)->contains(fn (CarbonImmutable $opened) => $opened->eq($month));
            $certain = [];
            $labels = [];
            $onCard = [];

            foreach ($charges as $charge) {
                if ($charge->isActual !== $isOpened || ! $charge->isActiveIn($month)) {
                    continue;
                }

                $certain[$charge->row] = ($certain[$charge->row] ?? 0) + $charge->cents;
                $label = $charge->schedule?->labelIn($month);

                if ($label !== null) {
                    $labels[$charge->row][] = $label;
                }

                $onCard[$charge->row] = ($onCard[$charge->row] ?? 0) + ($charge->isOnCard ? $charge->cents : 0);
            }

            // A recurring bill paid by card also shows up in that row's card average; count it once.
            $estimates = [];

            foreach ($isOpened ? [] : $averages as $row => $average) {
                $estimates[$row] = max(0, $average - ($onCard[$row] ?? 0));
            }

            foreach (array_keys($certain + $estimates) as $row) {
                $estimate = $estimates[$row] ?? 0;

                if (! isset($certain[$row]) && $estimate === 0) {
                    continue;
                }

                $rowLabels = $labels[$row] ?? [];

                $cells[$row][$index] = new ProjectionCellData(
                    cents: ($certain[$row] ?? 0) + $estimate,
                    isEstimated: $estimate > 0,
                    installment: count($rowLabels) === 1 ? $rowLabels[0] : null,
                );
            }
        }

        return $cells;
    }

    /**
     * Spending totals over the history months turned into a monthly average. A row seen in
     * only one of three months still divides by three, so a one-off purchase is diluted.
     *
     * @param  array<string, int>  $totals
     * @return array<string, int>
     */
    public static function averages(array $totals, int $historyMonths): array
    {
        if ($historyMonths === 0) {
            return [];
        }

        return array_map(fn (int $total) => (int) round($total / $historyMonths), $totals);
    }
}
