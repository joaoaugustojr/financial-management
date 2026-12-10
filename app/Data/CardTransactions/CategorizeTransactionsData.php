<?php

namespace App\Data\CardTransactions;

use App\Support\Tenancy\TenantRule;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * Classifies a group of card transactions at once (usually every row sharing a
 * description). Only the fields sent change, so "para quem" can be set before the
 * subcategory is chosen. A null subcategory clears a wrong choice.
 */
#[MapName(SnakeCaseMapper::class)]
class CategorizeTransactionsData extends Data
{
    /**
     * @param  list<int>  $ids
     */
    public function __construct(
        public array $ids,
        public int|null|Optional $subcategoryId,
        public int|null|Optional $personId,
        public int|null|Optional $reimbursedById,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'distinct', TenantRule::exists('card_transactions')],
            'subcategory_id' => ['sometimes', 'nullable', 'integer', TenantRule::exists('subcategories')],
            'person_id' => ['sometimes', 'nullable', 'integer', TenantRule::exists('people')],
            'reimbursed_by_id' => ['sometimes', 'nullable', 'integer', TenantRule::exists('people')],
        ];
    }
}
