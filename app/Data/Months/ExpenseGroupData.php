<?php

namespace App\Data\Months;

use App\Enums\CategoryIcon;
use Spatie\LaravelData\Data;

/**
 * One category block of the month's expenses: its bills and its card spending.
 * Card spending without a subcategory forms the last block, "Sem categoria".
 */
class ExpenseGroupData extends Data
{
    /**
     * @param  list<BillData>  $bills
     * @param  list<CardSpendingData>  $cardSpending
     */
    public function __construct(
        public string $key,
        public string $name,
        public ?CategoryIcon $icon,
        public array $bills,
        public array $cardSpending,
        public int $totalCents,
    ) {}
}
