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
        public string $dueDate,
        public ?string $paidOn,
        public BillStatus $status,
        public int $expectedCents,
        public ?int $downPaymentCents,
        public ?int $splitInstallmentsCount,
        public ?int $splitInstallmentCents,
        public ?string $splitFirstMonth,
        public ?int $splitInterestCents,
        public int $mineCents,
        public int $deferredCents,
        public bool $canSplit,
        public ?string $splitSubcategoryName,
        public array $thirdParties,
    ) {}

    /**
     * Query the statement with `withTotals()`.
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
            mineCents: $totalCents - $thirdPartyCents,
            deferredCents: $statement->deferredCents($totalCents),
            canSplit: $statement->splitRefusal($totalCents) === null,
            splitSubcategoryName: $statement->splitPlan?->subcategory?->name,
            thirdParties: $thirdParties,
        );
    }
}
