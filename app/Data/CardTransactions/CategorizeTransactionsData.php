<?php

namespace App\Data\CardTransactions;

use App\Support\Tenancy\TenantRule;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Categorizes a group of card transactions at once (usually every row sharing a description).
 */
#[MapName(SnakeCaseMapper::class)]
class CategorizeTransactionsData extends Data
{
    /**
     * @param  list<int>  $ids
     */
    public function __construct(
        public array $ids,
        public int $subcategoryId,
        public ?int $personId,
        public ?int $reimbursedById,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'distinct', TenantRule::exists('card_transactions')],
            'subcategory_id' => ['required', 'integer', TenantRule::exists('subcategories')],
            'person_id' => ['nullable', 'integer', TenantRule::exists('people')],
            'reimbursed_by_id' => ['nullable', 'integer', TenantRule::exists('people')],
        ];
    }
}
