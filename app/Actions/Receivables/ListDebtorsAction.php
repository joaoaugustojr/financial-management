<?php

namespace App\Actions\Receivables;

use App\Data\Receivables\LoanData;
use App\Data\Receivables\ReceivableItemData;
use App\Data\Receivables\ReceivablePersonData;
use App\Enums\ReceivableStatus;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\InstallmentPlan;
use App\Models\Loan;
use App\Models\PaymentMonth;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Repayment;
use App\Support\Installments\InstallmentSchedule;
use App\Support\Receivables\AllocatedDebt;
use App\Support\Receivables\Debt;
use App\Support\Receivables\RepaymentAllocation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * @phpstan-type Fields array{key: string, name: string|null, installment: string|null, month: string|null, cardName: string|null, transactionsCount: int|null, loan: LoanData|null}
 * @phpstan-type Line array{personId: int, sortKey: string, debt: Debt, fields: Fields}
 */
class ListDebtorsAction
{
    /**
     * What each person owes me, summed over every month: their "reembolsado por" card
     * charges (one line per invoice, one per installment) and loans, with repayments
     * spread oldest first, then the installments still to come on future invoices.
     * Items come oldest first.
     *
     * @return Collection<int, ReceivablePersonData>
     */
    public function handle(CarbonImmutable $today): Collection
    {
        [$registryLines, $registryExpected] = $this->registryCharges($today->startOfMonth());
        $lines = collect([...$this->cardMonths(), ...$this->installments(), ...$registryLines, ...$this->loans()])->groupBy('personId');
        $expected = $this->expectedInstallments()->concat($registryExpected)->groupBy('personId');
        $repaid = Repayment::query()
            ->selectRaw('person_id, sum(amount_cents) as total_cents')
            ->groupBy('person_id')
            ->pluck('total_cents', 'person_id');

        return Person::query()
            ->whereKey($lines->keys()->concat($expected->keys())->concat($repaid->keys())->unique())
            ->orderBy('name')
            ->get()
            ->toBase()
            ->map(fn (Person $person) => $this->person(
                $person,
                $lines->get($person->id, collect()),
                $expected->get($person->id, collect())->pluck('item'),
                (int) $repaid->get($person->id, 0),
                $today,
            ));
    }

    /**
     * @param  Collection<int, Line>  $lines
     * @param  Collection<int, ReceivableItemData>  $expected
     */
    private function person(Person $person, Collection $lines, Collection $expected, int $repaidCents, CarbonImmutable $today): ReceivablePersonData
    {
        $lines = $lines->sortBy('sortKey')->values();
        $allocated = RepaymentAllocation::allocate(array_values($lines->pluck('debt')->all()), $repaidCents, $today);

        $items = $lines->map(fn (array $line, int $index) => new ReceivableItemData(
            ...$line['fields'],
            amountCents: $allocated[$index]->debt->amountCents,
            receivedCents: $allocated[$index]->receivedCents,
            openCents: $allocated[$index]->openCents(),
            status: $allocated[$index]->status,
        ));

        return new ReceivablePersonData(
            id: $person->id,
            name: $person->name,
            openCents: array_sum(array_map(fn (AllocatedDebt $debt) => $debt->openCents(), $allocated)),
            receivedCents: $repaidCents,
            items: array_values($items->concat($expected->sortBy('month'))->all()),
        );
    }

    /**
     * @return list<Line>
     */
    private function cardMonths(): array
    {
        return array_values(CardTransaction::query()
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
                    'sortKey' => self::sortKey($statement->due_date, 1, $statement->id),
                    'debt' => new Debt((int) $row->getAttribute('total_cents')),
                    'fields' => [
                        'key' => "card-{$statement->id}-{$row->reimbursed_by_id}",
                        'name' => $count === 1 ? (string) $row->getAttribute('description') : null,
                        'installment' => null,
                        'month' => $statement->payment_month->toDateString(),
                        'cardName' => $statement->paymentSource->name,
                        'transactionsCount' => $count,
                        'loan' => null,
                    ],
                ];
            })->all());
    }

    /**
     * @return list<Line>
     */
    private function installments(): array
    {
        return array_values(CardTransaction::query()
            ->thirdParty()
            ->whereNotNull('installment_number')
            ->with(['statement.paymentSource', 'installmentPlan'])
            ->get()
            ->toBase()
            ->map(fn (CardTransaction $transaction): array => [
                'personId' => (int) $transaction->reimbursed_by_id,
                'sortKey' => self::sortKey($transaction->statement->due_date, 2, $transaction->id),
                'debt' => new Debt($transaction->amount_cents),
                'fields' => [
                    'key' => "installment-{$transaction->id}",
                    'name' => $transaction->installmentPlan->name ?? $transaction->description,
                    'installment' => $transaction->installmentLabel(),
                    'month' => $transaction->statement->payment_month->toDateString(),
                    'cardName' => $transaction->statement->paymentSource->name,
                    'transactionsCount' => null,
                    'loan' => null,
                ],
            ])->all());
    }

    /**
     * Manual plans and recurring bills on a card that someone pays back. The registry only
     * projects: a month is owed once opened, unless that card's invoice was imported for it
     * (its lines carry the debt then); from this month on a parcel is expected; months
     * before the system was in use are left out.
     *
     * ponytail: computed from the registry, so editing or deleting the row rewrites past debts; store them if that bites.
     *
     * @return array{0: list<Line>, 1: list<array{personId: int, item: ReceivableItemData}>}
     */
    private function registryCharges(CarbonImmutable $current): array
    {
        $opened = PaymentMonth::query()->pluck('payment_month')->map(fn (CarbonImmutable $month) => $month->toDateString());
        $imported = CardStatement::query()->get(['payment_source_id', 'payment_month'])
            ->map(fn (CardStatement $statement) => "{$statement->payment_source_id}|{$statement->payment_month->toDateString()}")
            ->flip();

        $plans = InstallmentPlan::query()->whereNotNull('reimbursed_by_id')->with('paymentSource')->orderBy('id')->get()
            ->flatMap(fn (InstallmentPlan $plan) => array_map(fn (int $number) => [
                'model' => $plan,
                'month' => $plan->first_month->addMonthsNoOverflow($number - 1),
                'amountCents' => $plan->installment_cents,
                'key' => "plan-{$plan->id}-{$number}",
                'installment' => InstallmentSchedule::label($number, $plan->installments_count),
            ], range(1, $plan->installments_count)));

        $bills = RecurringBill::query()->whereNotNull('reimbursed_by_id')->where('is_active', true)->with('paymentSource')->orderBy('id')->get()
            ->flatMap(fn (RecurringBill $bill) => $opened
                ->map(fn (string $month) => CarbonImmutable::parse($month))
                ->filter(fn (CarbonImmutable $month) => $month->gte($bill->starts_month) && ($bill->ends_month === null || $month->lte($bill->ends_month)))
                ->map(fn (CarbonImmutable $month) => [
                    'model' => $bill,
                    'month' => $month,
                    'amountCents' => $bill->expected_cents,
                    'key' => "recurring-{$bill->id}-{$month->toDateString()}",
                    'installment' => null,
                ]));

        $lines = [];
        $expected = [];

        foreach ($plans->toBase()->concat($bills) as $charge) {
            /** @var InstallmentPlan|RecurringBill $model */
            $model = $charge['model'];
            $month = $charge['month']->toDateString();
            $fields = [
                'key' => $charge['key'],
                'name' => $model->name,
                'installment' => $charge['installment'],
                'month' => $month,
                'cardName' => $model->paymentSource->name,
                'transactionsCount' => null,
                'loan' => null,
            ];

            if ($opened->contains($month)) {
                if (! $imported->has("{$model->payment_source_id}|{$month}")) {
                    $lines[] = [
                        'personId' => (int) $model->reimbursed_by_id,
                        'sortKey' => self::sortKey($charge['month'], 2, $model->id),
                        'debt' => new Debt($charge['amountCents']),
                        'fields' => $fields,
                    ];
                }
            } elseif ($charge['month']->gte($current)) {
                $expected[] = ['personId' => (int) $model->reimbursed_by_id, 'item' => self::expectedItem($fields, $charge['amountCents'])];
            }
        }

        return [$lines, $expected];
    }

    /**
     * @return list<Line>
     */
    private function loans(): array
    {
        return array_values(Loan::query()
            ->get()
            ->toBase()
            ->map(fn (Loan $loan): array => [
                'personId' => $loan->person_id,
                'sortKey' => self::sortKey($loan->lent_on, 0, $loan->id),
                'debt' => new Debt($loan->amount_cents, $loan->due_on),
                'fields' => [
                    'key' => "loan-{$loan->id}",
                    'name' => $loan->description,
                    'installment' => null,
                    'month' => null,
                    'cardName' => null,
                    'transactionsCount' => null,
                    'loan' => LoanData::fromModel($loan),
                ],
            ])->all());
    }

    /**
     * Parcels of a card plan still to come, owed by whoever pays back its latest imported
     * parcel. They owe nothing yet, so repayments don't reach them.
     *
     * @return Collection<int, array{personId: int, item: ReceivableItemData}>
     */
    private function expectedInstallments(): Collection
    {
        return InstallmentPlan::query()
            ->withLatestParcel()
            ->with('paymentSource')
            ->get()
            ->toBase()
            ->filter(fn (InstallmentPlan $plan) => $plan->latest_reimbursed_by_id !== null)
            ->flatMap(function (InstallmentPlan $plan): array {
                $next = (int) $plan->latest_installment_number + 1;

                return array_map(fn (int $number) => [
                    'personId' => (int) $plan->latest_reimbursed_by_id,
                    'item' => self::expectedItem([
                        'key' => "expected-{$plan->id}-{$number}",
                        'name' => $plan->name,
                        'installment' => InstallmentSchedule::label($number, $plan->installments_count),
                        'month' => $plan->first_month->addMonthsNoOverflow($number - 1)->toDateString(),
                        'cardName' => $plan->paymentSource?->name,
                        'transactionsCount' => null,
                        'loan' => null,
                    ], $plan->installment_cents),
                ], $next > $plan->installments_count ? [] : range($next, $plan->installments_count));
            });
    }

    /**
     * @param  Fields  $fields
     */
    private static function expectedItem(array $fields, int $amountCents): ReceivableItemData
    {
        return new ReceivableItemData(...$fields, amountCents: $amountCents, receivedCents: 0, openCents: 0, status: ReceivableStatus::Expected);
    }

    /**
     * The order repayments pay debts in: invoice due date or loan date, then on the same
     * day loans, invoices and installments, then creation.
     */
    private static function sortKey(CarbonImmutable $date, int $rank, int $id): string
    {
        return sprintf('%s|%d|%010d', $date->toDateString(), $rank, $id);
    }
}
