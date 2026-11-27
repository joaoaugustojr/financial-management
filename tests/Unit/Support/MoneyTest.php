<?php

use App\Support\Money\Money;

test('brazilian money input becomes cents', function (string $input, int $cents) {
    expect(Money::toCents($input))->toBe($cents);
})->with([
    ['1.234,56', 123456],
    ['1234,56', 123456],
    ['1234,5', 123450],
    ['1234', 123400],
    ['0,99', 99],
    [' 12.000 ', 1200000],
]);

test('ambiguous or broken input is rejected', function (string $input) {
    expect(fn () => Money::toCents($input))->toThrow(InvalidArgumentException::class);
})->with(['1.234.56', '12,345', 'abc', '', '1234.5', '-10']);
