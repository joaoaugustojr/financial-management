<?php

namespace App\Data\Months;

use App\Enums\BillStatus;
use App\Models\CardTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

/**
 * My own card spending in the month for one subcategory, card and "para quem":
 * the sum of the invoice's transactions, third parties left out. Its status is the
 * invoice's, since the invoice is what gets paid.
 */
class CardSpendingData extends Data
{
    /**
     * @param  list<CardSpendingTransactionData>  $transactions  newest first
     */
    public function __construct(
        public string $key,
        public int $paymentSourceId,
        public string $cardName,
        public ?string $subcategoryName,
        public ?string $personName,
        public int $totalCents,
        public int $transactionsCount,
        public BillStatus $status,
        public array $transactions,
    ) {}

    /**
     * One row from the transactions of a single statement, subcategory and person, newest
     * first, with `statement.paymentSource`, `subcategory` and `person` loaded.
     *
     * @param  Collection<int, CardTransaction>  $transactions
     */
    public static function fromTransactions(Collection $transactions, CarbonImmutable $today): self
    {
        /** @var CardTransaction $first */
        $first = $transactions->first();

        return new self(
            key: "{$first->card_statement_id}-{$first->subcategory_id}-{$first->person_id}",
            paymentSourceId: $first->statement->payment_source_id,
            cardName: $first->statement->paymentSource->name,
            subcategoryName: $first->subcategory?->name,
            personName: $first->person?->name,
            totalCents: (int) $transactions->sum('amount_cents'),
            transactionsCount: $transactions->count(),
            status: $first->statement->status($today),
            transactions: array_values($transactions->map(CardSpendingTransactionData::fromModel(...))->all()),
        );
    }
}
