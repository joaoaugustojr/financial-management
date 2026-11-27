<?php

namespace App\Rules;

use App\Support\Money\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Brazilian money text ("1.234,56") that MoneyCast can turn into cents.
 */
class MoneyAmount implements ValidationRule
{
    public function __construct(
        private bool $positive = false,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(Money::PATTERN, trim($value)) !== 1) {
            $fail('validation.money_format')->translate();

            return;
        }

        if ($this->positive && Money::toCents($value) === 0) {
            $fail('validation.money_positive')->translate();
        }
    }
}
