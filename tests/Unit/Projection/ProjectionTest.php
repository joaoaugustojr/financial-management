<?php

use App\Support\Installments\InstallmentSchedule;
use App\Support\Projection\ProjectedCharge;
use App\Support\Projection\Projection;
use Carbon\CarbonImmutable;

function projectionMonth(string $value): CarbonImmutable
{
    return CarbonImmutable::parse($value.'-01');
}

/**
 * @return list<CarbonImmutable>
 */
function projectionMonths(string $first, int $count): array
{
    return array_map(fn (int $offset) => projectionMonth($first)->addMonthsNoOverflow($offset), range(0, $count - 1));
}

test('an installment plan ending mid-window across the year stops after its last parcel', function () {
    $plan = ProjectedCharge::installments('car', 95000, new InstallmentSchedule(projectionMonth('2026-11'), 3));

    $cells = Projection::cells(projectionMonths('2026-12', 3), [$plan]);

    expect($cells['car'][0]->installment)->toBe('2/3')
        ->and($cells['car'][1]->installment)->toBe('3/3')
        ->and($cells['car'][1]->cents)->toBe(95000)
        ->and($cells['car'][1]->isEstimated)->toBeFalse()
        ->and($cells['car'])->not->toHaveKey(2);
});

test('a row mixing a recurring bill and one plan keeps the plan\'s k/n', function () {
    $recurring = new ProjectedCharge('house', 20000, projectionMonth('2027-01'));
    $plan = ProjectedCharge::installments('house', 95000, new InstallmentSchedule(projectionMonth('2027-01'), 3));

    $cells = Projection::cells(projectionMonths('2027-01', 1), [$recurring, $plan]);

    expect($cells['house'][0]->cents)->toBe(115000)
        ->and($cells['house'][0]->installment)->toBe('1/3');
});

test('a recurring charge only counts inside its active range', function () {
    $charge = new ProjectedCharge('gym', 10000, projectionMonth('2027-02'), projectionMonth('2027-03'));

    $cells = Projection::cells(projectionMonths('2027-01', 4), [$charge]);

    expect(array_keys($cells['gym']))->toBe([1, 2]);
});

test('the card average is estimated, net of recurring bills already paid by card', function () {
    $streaming = new ProjectedCharge('streaming', 4000, projectionMonth('2027-01'), isOnCard: true);
    $energy = new ProjectedCharge('energy', 20000, projectionMonth('2027-01'));

    $cells = Projection::cells(projectionMonths('2027-01', 1), [$streaming, $energy], [
        'streaming' => 5000,
        'energy' => 3000,
        'fuel' => 70000,
        'refunds' => -500,
    ]);

    expect($cells['streaming'][0]->cents)->toBe(5000)
        ->and($cells['streaming'][0]->isEstimated)->toBeTrue()
        ->and($cells['energy'][0]->cents)->toBe(23000)
        ->and($cells['fuel'][0]->cents)->toBe(70000)
        ->and($cells)->not->toHaveKey('refunds');
});

test('an opened month shows only its real amounts', function () {
    $recurring = new ProjectedCharge('energy', 20000, projectionMonth('2027-01'));
    $actual = ProjectedCharge::actual('energy', 21500, projectionMonth('2027-02'));

    $cells = Projection::cells(projectionMonths('2027-01', 2), [$recurring, $actual], ['fuel' => 70000], [projectionMonth('2027-02')]);

    expect($cells['energy'][0]->cents)->toBe(20000)
        ->and($cells['energy'][1]->cents)->toBe(21500)
        ->and($cells['fuel'])->not->toHaveKey(1);
});

test('averages divide by the history months, even where a row did not appear', function () {
    expect(Projection::averages(['fuel' => 90000, 'gift' => 30000], 3))->toBe(['fuel' => 30000, 'gift' => 10000])
        ->and(Projection::averages(['fuel' => 90000], 2))->toBe(['fuel' => 45000])
        ->and(Projection::averages(['fuel' => 90000], 0))->toBe([]);
});
