<?php

namespace App\Actions\Receivables;

use App\Data\Receivables\ReceivableItemData;
use App\Data\Receivables\ReceivablePersonData;
use App\Data\Receivables\ReceivablesSummaryData;
use App\Data\Receivables\RepaymentData;
use App\Enums\ReceivableStatus;
use App\Models\CardStatement;
use App\Models\Repayment;
use Carbon\CarbonImmutable;

class ShowReceivablesAction
{
    public function __construct(private ListDebtorsAction $debtors) {}

    /**
     * @return array{debtors: list<ReceivablePersonData>, repayments: list<RepaymentData>, summary: ReceivablesSummaryData}
     */
    public function handle(CarbonImmutable $today): array
    {
        $month = $today->startOfMonth();
        $debtors = $this->debtors->handle($today);
        $monthRepayments = Repayment::query()->whereBetween('received_on', [$month, $month->endOfMonth()]);

        return [
            'debtors' => array_values($debtors->all()),
            'repayments' => array_values(Repayment::query()->with('person')->latest('received_on')->latest('id')->limit(5)->get()->map(RepaymentData::fromModel(...))->all()),
            'summary' => new ReceivablesSummaryData(
                month: $month->toDateString(),
                openCents: (int) $debtors->sum('openCents'),
                debtorsCount: $debtors->where('openCents', '>', 0)->count(),
                overdueCents: (int) $debtors->flatMap(fn (ReceivablePersonData $person) => $person->items)
                    ->filter(fn (ReceivableItemData $item) => $item->status === ReceivableStatus::Overdue)
                    ->sum('openCents'),
                receivedThisMonthCents: (int) (clone $monthRepayments)->sum('amount_cents'),
                repaymentsThisMonthCount: $monthRepayments->count(),
                onCardsThisMonthCents: (int) CardStatement::query()->where('payment_month', $month)->withTotals()->get()->sum('third_party_cents'),
            ),
        ];
    }
}
