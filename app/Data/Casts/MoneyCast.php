<?php

namespace App\Data\Casts;

use App\Support\Money\Money;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * "1.234,56" → 123456 cents. Pair it with the MoneyAmount rule on the raw input.
 */
class MoneyCast implements Cast
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<Data>  $context
     */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): int
    {
        return is_int($value) ? $value : Money::toCents((string) $value);
    }
}
