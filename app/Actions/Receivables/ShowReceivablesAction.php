<?php

namespace App\Actions\Receivables;

use App\Data\Receivables\LoanData;
use App\Data\Receivables\ReceivableItemData;
use App\Data\Receivables\ReceivablePersonData;
use App\Data\Receivables\ReceivablesSummaryData;
use App\Data\Receivables\RepaymentData;
use App\Enums\ReceivableStatus;
use App\Models\CardTransaction;
use App\Models\InstallmentPlan;
use App\Models\Loan;
use App\Models\Person;
use App\Models\Repayment;
use App\Support\Installments\InstallmentSchedule;
use App\Support\Receivables\AllocatedDebt;
use App\Support\Receivables\Debt;
use App\Support\Receivables\RepaymentAllocation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * @phpstan-type Line array{personId: int, sortKey: string, debt: Debt, item: ReceivableItemData}
 */
class ShowReceivablesAction
{
    /**
     * What each person owes me, summed over every month: their "reembolsado por" card
     * charges (one line per card month, one per installment) and loans, with repayments
     * spread oldest first, plus the installments still to come on future invoices.
     *
     * @return array{debtors: list<ReceivablePersonData>, repayments: list<RepaymentData>, summary: ReceivablesSummaryData}
     */
    public function handle(CarbonImmutable $today): array
    {
        $month = $today->startOfMonth();
        $lines = $this->cardMonths()->concat($this->installments())->concat($this->loans())->groupBy('personId');
        $expected = $this->expectedInstallments()->groupBy('personId')->map(fn (Collection $rows) => $rows->pluck('item'));
        $repaid = Repayment::query()->selectRaw('person_id, sum(amount_cents) as total_cents')->groupBy('person_id')->pluck('total_cents', 'person_id');

        $people = Person::query()
            ->whereKey($lines->keys()->concat($expected->keys())->concat($repaid->keys())->unique())
            ->orderBy('name')
            ->get()
            ->map(fn (Person $person) => $this->person($person, $lines->get($person->id, collect()), $expected->get($person->id, collect()), (int) $repaid->get($person->id, 0), $today));

        $monthRepayments = Repayment::query()->whereBetween('received_on', [$month, $month->endOfMonth()]);
        $allItems = $people->flatMap(fn (ReceivablePersonData $person) => $person->items);

        return [
            'debtors' => array_values($people->all()),
            'repayments' => array_values(Repayment::query()->with('person')->latest('received_on')->latest('id')->limit(5)->get()->map(RepaymentData::fromModel(...))->all()),
            'summary' => new ReceivablesSummaryData(
                month: $month->toDateString(),
                openCents: (int) $people->sum('openCents'),
                debtorsCount: $people->where('openCents', '>', 0)->count(),
                overdueCents: (int) $allItems->where('status', ReceivableStatus::Overdue)->sum(fn (ReceivableItemData $item) => $item->amountCents - $item->receivedCents),
                receivedThisMonthCents: (int) (clone $monthRepayments)->sum('amount_cents'),
                repaymentsThisMonthCount: $monthRepayments->count(),
                onCardsThisMonthCents: (int) CardTransaction::query()->thirdParty()->whereHas('statement', fn ($query) => $query->where('payment_month', $month))->sum('amount_cents'),
            ),
        ];
    }

    /**
     * @param  Collection<int, Line>  $lines
     * @param  Collection<int, ReceivableItemData>  $expected
     */
    private function person(Person $person, Collection $lines, Collection $expected, int $repaidCents, CarbonImmutable $today): ReceivablePersonData
    {
        $lines = $lines->sortBy('sortKey')->values();
        $allocated = RepaymentAllocation::allocate(
            array_values($lines->map(fn (array $line) => $line['debt'])->all()),
            $repaidCents,
            $today,
        );
        $items = $lines->map(function (array $line, int $index) use ($allocated): ReceivableItemData {
            $line['item']->receivedCents = $allocated[$index]->receivedCents;
            $line['item']->status = $allocated[$index]->status;

            return $line['item'];
        });

        return new ReceivablePersonData(
            id: $person->id,
            name: $person->name,
            openCents: array_sum(array_map(fn (AllocatedDebt $debt) => $debt->openCents(), $allocated)),
            receivedCents: $repaidCents,
            items: array_values($expected->sortByDesc('month')->concat($items->reverse())->all()),
        );
    }

    /**
     * Plain charges, one line per person and invoice.
     *
     * @return Collection<int, Line>
     */
    private function cardMonths(): Collection
    {
        return CardTransaction::query()
            ->thirdParty()
            ->whereNull('installment_number')
            ->selectRaw('reimbursed_by_id, card_statement_id, sum(amount_cents) as total_cents, count(*) as transactions_count, min(description) as description')
            ->groupBy('reimbursed_by_id', 'card_statement_id')
            ->get()
            ->load('statement.paymentSource')
            ->toBase()
            ->map(function (CardTransaction $row): array {
                $count = (int) $row->getAttribute('transactions_count');
                $statement = $row->statement;

                return [
                    'personId' => (int) $row->reimbursed_by_id,
                    'sortKey' => "{$statement->due_date->toDateString()}|1|{$statement->id}",
                    'debt' => new Debt((int) $row->getAttribute('total_cents')),
                    'item' => new ReceivableItemData(
                        key: "card-{$statement->id}-{$row->reimbursed_by_id}",
                        name: $count === 1 ? (string) $row->getAttribute('description') : "{$count} lançamentos no cartão",
                        installment: null,
                        month: $statement->payment_month->toDateString(),
                        cardName: $statement->paymentSource->name,
                        transactionsCount: $count,
                        loan: null,
                        amountCents: (int) $row->getAttribute('total_cents'),
                        receivedCents: 0,
                        status: ReceivableStatus::Pending,
                    ),
                ];
            });
    }

    /**
     * @return Collection<int, Line>
     */
    private function installments(): Collection
    {
        return CardTransaction::query()
            ->thirdParty()
            ->whereNotNull('installment_number')
            ->with(['statement.paymentSource', 'installmentPlan'])
            ->get()
            ->toBase()
            ->map(fn (CardTransaction $transaction): array => [
                'personId' => (int) $transaction->reimbursed_by_id,
                'sortKey' => "{$transaction->statement->due_date->toDateString()}|2|{$transaction->id}",
                'debt' => new Debt($transaction->amount_cents),
                'item' => new ReceivableItemData(
                    key: "installment-{$transaction->id}",
                    name: $transaction->installmentPlan->name ?? $transaction->description,
                    installment: $transaction->installmentLabel(),
                    month: $transaction->statement->payment_month->toDateString(),
                    cardName: $transaction->statement->paymentSource->name,
                    transactionsCount: null,
                    loan: null,
                    amountCents: $transaction->amount_cents,
                    receivedCents: 0,
                    status: ReceivableStatus::Pending,
                ),
            ]);
    }

    /**
     * @return Collection<int, Line>
     */
    private function loans(): Collection
    {
        return Loan::query()->get()->toBase()->map(fn (Loan $loan): array => [
            'personId' => $loan->person_id,
            'sortKey' => "{$loan->lent_on->toDateString()}|0|{$loan->id}",
            'debt' => new Debt($loan->amount_cents, $loan->due_on),
            'item' => new ReceivableItemData(
                key: "loan-{$loan->id}",
                name: $loan->description,
                installment: null,
                month: null,
                cardName: null,
                transactionsCount: null,
                loan: LoanData::fromModel($loan),
                amountCents: $loan->amount_cents,
                receivedCents: 0,
                status: ReceivableStatus::Pending,
            ),
        ]);
    }

    /**
     * Parcels of a card plan still to come, for whoever pays back its latest imported parcel.
     *
     * @return Collection<int, array{personId: int, item: ReceivableItemData}>
     */
    private function expectedInstallments(): Collection
    {
        $latest = fn (string $column) => CardTransaction::query()
            ->select($column)
            ->whereColumn('installment_plan_id', 'installment_plans.id')
            ->orderByDesc('installment_number')
            ->limit(1);

        return InstallmentPlan::query()
            ->select('installment_plans.*')
            ->addSelect(['last_reimbursed_by_id' => $latest('reimbursed_by_id'), 'last_number' => $latest('installment_number')])
            ->with('paymentSource')
            ->get()
            ->toBase()
            ->filter(fn (InstallmentPlan $plan) => $plan->getAttribute('last_reimbursed_by_id') !== null)
            ->flatMap(function (InstallmentPlan $plan): array {
                $next = (int) $plan->getAttribute('last_number') + 1;

                return array_map(fn (int $number) => [
                    'personId' => (int) $plan->getAttribute('last_reimbursed_by_id'),
                    'item' => new ReceivableItemData(
                        key: "expected-{$plan->id}-{$number}",
                        name: $plan->name,
                        installment: InstallmentSchedule::label($number, $plan->installments_count),
                        month: $plan->first_month->addMonthsNoOverflow($number - 1)->toDateString(),
                        cardName: $plan->paymentSource?->name,
                        transactionsCount: null,
                        loan: null,
                        amountCents: $plan->installment_cents,
                        receivedCents: 0,
                        status: ReceivableStatus::Expected,
                    ),
                ], $next > $plan->installments_count ? [] : range($next, $plan->installments_count));
            });
    }
}
