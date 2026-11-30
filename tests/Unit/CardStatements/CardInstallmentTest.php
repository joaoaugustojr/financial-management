<?php

use App\Support\CardStatements\CardInstallment;
use Carbon\CarbonImmutable;

test('the first parcel month is counted back from the parcel on the invoice', function (string $paymentMonth, int $number, string $firstMonth) {
    expect(CardInstallment::firstMonth(CarbonImmutable::parse($paymentMonth), $number)->toDateString())->toBe($firstMonth);
})->with([
    'first parcel' => ['2027-03-01', 1, '2027-03-01'],
    'second parcel' => ['2027-03-01', 2, '2027-02-01'],
    'across the year' => ['2027-02-01', 5, '2026-10-01'],
]);

test('parcels of one purchase differ by less than one cent per parcel', function (int $planCents, int $amountCents, int $count, bool $isSame) {
    expect(CardInstallment::isSameParcel($planCents, $amountCents, $count))->toBe($isSame);
})->with([
    'equal' => [5000, 5000, 3, true],
    'rounded remainder' => [10147, 10145, 3, true],
    'too far for 3 parcels' => [10147, 10144, 3, false],
    'another purchase' => [10147, 6898, 3, false],
]);
