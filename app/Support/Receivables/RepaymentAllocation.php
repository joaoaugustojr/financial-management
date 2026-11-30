<?php

namespace App\Support\Receivables;

use App\Enums\ReceivableStatus;
use Carbon\CarbonImmutable;

/**
 * Spreads what a person paid back over their debts, oldest first. Repayments point to
 * no debt in particular, so this is recalculated every time and follows any change
 * in the debts (a reimport, a new "reembolsado por", a loan edited). The panel's
 * preview (`repaymentPreview` in resources/js/lib/receivables.ts) walks the same way.
 */
final class RepaymentAllocation
{
    /**
     * @param  list<Debt>  $debts  oldest first
     * @return list<AllocatedDebt> in the same order
     */
    public static function allocate(array $debts, int $repaidCents, CarbonImmutable $today): array
    {
        $available = $repaidCents + array_sum(array_map(fn (Debt $debt) => max(0, -$debt->amountCents), $debts));

        return array_map(function (Debt $debt) use (&$available, $today): AllocatedDebt {
            if ($debt->amountCents <= 0) {
                return new AllocatedDebt($debt, $debt->amountCents, ReceivableStatus::Received);
            }

            $received = min($available, $debt->amountCents);
            $available -= $received;

            return new AllocatedDebt($debt, $received, match (true) {
                $received === $debt->amountCents => ReceivableStatus::Received,
                $debt->dueOn !== null && $debt->dueOn->lessThan($today) => ReceivableStatus::Overdue,
                $received > 0 => ReceivableStatus::Partial,
                default => ReceivableStatus::Pending,
            });
        }, $debts);
    }
}
