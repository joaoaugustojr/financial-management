<?php

namespace App\Data\CardTransactions;

use App\Models\CardTransaction;
use App\Support\CardStatements\CardDescription;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

/**
 * Transactions of one invoice that share a description key: categorized together. Each
 * parcel is a group of its own, since parcels at one store are different purchases.
 */
class TransactionGroupData extends Data
{
    /**
     * @param  list<int>  $transactionIds
     * @param  list<string>  $dates
     * @param  list<self>  $transactions  one group per transaction, to split the group (empty when it has one)
     */
    public function __construct(
        public string $key,
        public string $name,
        public array $transactionIds,
        public array $dates,
        public int $totalCents,
        public ?string $installment,
        public ?int $subcategoryId,
        public ?int $personId,
        public ?int $reimbursedById,
        public bool $isCategorized,
        public bool $isFromLink,
        public array $transactions,
    ) {}

    /**
     * Groups by `CardDescription::groupKey()`, in name order.
     *
     * @param  Collection<int, CardTransaction>  $transactions
     * @return list<self>
     */
    public static function fromTransactions(Collection $transactions): array
    {
        return array_values($transactions->sortBy(['posted_on', 'id'])
            ->groupBy(fn (CardTransaction $transaction) => CardDescription::groupKey($transaction->description)
                .($transaction->installment_number === null ? '' : "#{$transaction->id}"))
            ->map(fn (Collection $group, string $key) => self::fromGroup($key, $group))
            ->sortBy(fn (self $group) => mb_strtolower($group->name))
            ->all());
    }

    /**
     * @param  Collection<int, CardTransaction>  $group
     */
    private static function fromGroup(string $key, Collection $group): self
    {
        /** @var CardTransaction $first */
        $first = $group->first();

        return new self(
            key: $key,
            name: CardDescription::name($first->description),
            transactionIds: array_values($group->pluck('id')->all()),
            dates: array_values($group->map(fn (CardTransaction $transaction) => $transaction->posted_on->toDateString())->all()),
            totalCents: (int) $group->sum('amount_cents'),
            installment: $group->count() === 1 ? $first->installmentLabel() : null,
            subcategoryId: $first->subcategory_id,
            personId: $first->person_id,
            reimbursedById: $first->reimbursed_by_id,
            isCategorized: $group->every(fn (CardTransaction $transaction) => $transaction->subcategory_id !== null),
            isFromLink: $group->every(fn (CardTransaction $transaction) => $transaction->is_from_link),
            transactions: $group->count() === 1 ? [] : array_values($group
                ->map(fn (CardTransaction $transaction) => self::fromGroup("{$key}#{$transaction->id}", collect([$transaction])))
                ->all()),
        );
    }
}
