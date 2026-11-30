<?php

namespace App\Data\CardStatements;

use App\Enums\BillStatus;
use App\Models\CardStatement;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class CardStatementData extends Data
{
    /**
     * @param  list<ThirdPartyShareData>  $thirdParties
     */
    public function __construct(
        public int $id,
        public int $paymentSourceId,
        public string $cardName,
        public int $totalCents,
        public int $transactionsCount,
        public ?int $paidCents,
        public int $amountCents,
        public string $dueDate,
        public ?string $paidOn,
        public BillStatus $status,
        public int $expectedCents,
        public ?int $downPaymentCents,
        public ?int $splitInstallmentsCount,
        public ?int $splitInstallmentCents,
        public ?string $splitFirstMonth,
        public ?int $splitInterestCents,
        public int $thirdPartyCents,
        public int $mineCents,
        public int $deferredCents,
        public int $monthExpenseCents,
        public array $thirdParties,
    ) {}

    /**
     * Query the statement with `withTotals()`. The month's expense is my own part of the
     * invoice, without third parties, minus what a split leaves for the next months.
     *
     * @param  list<ThirdPartyShareData>  $thirdParties
     */
    public static function fromModel(CardStatement $statement, CarbonImmutable $today, array $thirdParties = []): self
    {
        $totalCents = (int) $statement->transactions_sum_amount_cents;
        $thirdPartyCents = (int) $statement->third_party_cents;

        return new self(
            id: $statement->id,
            paymentSourceId: $statement->payment_source_id,
            cardName: $statement->paymentSource->name,
            totalCents: $totalCents,
            transactionsCount: (int) $statement->transactions_count,
            paidCents: $statement->paid_cents,
            amountCents: $statement->paid_cents ?? $statement->expectedCents($totalCents),
            dueDate: $statement->due_date->toDateString(),
            paidOn: $statement->paid_on?->toDateString(),
            status: $statement->status($today),
            expectedCents: $statement->expectedCents($totalCents),
            downPaymentCents: $statement->down_payment_cents,
            splitInstallmentsCount: $statement->splitPlan?->installments_count,
            splitInstallmentCents: $statement->splitPlan?->installment_cents,
            splitFirstMonth: $statement->splitPlan?->first_month->toDateString(),
            splitInterestCents: $statement->splitPlan === null ? null
                : (int) $statement->down_payment_cents + $statement->splitPlan->installments_count * $statement->splitPlan->installment_cents - $totalCents,
            thirdPartyCents: $thirdPartyCents,
            mineCents: $totalCents - $thirdPartyCents,
            deferredCents: $statement->deferredCents($totalCents),
            monthExpenseCents: $totalCents - $thirdPartyCents - $statement->deferredCents($totalCents),
            thirdParties: $thirdParties,
        );
    }
}
