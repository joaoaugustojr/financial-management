<?php

use App\Support\Installments\InstallmentSchedule;
use Carbon\CarbonImmutable;

function scheduleMonth(string $value): CarbonImmutable
{
    return CarbonImmutable::parse($value.'-01');
}

test('first and last installments', function () {
    $plan = new InstallmentSchedule(scheduleMonth('2027-01'), 3);

    expect($plan->numberIn(scheduleMonth('2027-01')))->toBe(1);
    expect($plan->numberIn(scheduleMonth('2027-03')))->toBe(3);
    expect($plan->lastMonth()->format('Y-m'))->toBe('2027-03');
});

test('months outside the plan have no installment', function () {
    $plan = new InstallmentSchedule(scheduleMonth('2027-01'), 3);

    expect($plan->numberIn(scheduleMonth('2026-12')))->toBeNull();
    expect($plan->numberIn(scheduleMonth('2027-04')))->toBeNull();
});

test('a plan crossing the year keeps counting', function () {
    $plan = new InstallmentSchedule(scheduleMonth('2026-11'), 48);

    expect($plan->numberIn(scheduleMonth('2027-01')))->toBe(3);
    expect($plan->numberIn(scheduleMonth('2029-10')))->toBe(36);
    expect($plan->lastMonth()->format('Y-m'))->toBe('2030-10');
});

test('installments due up to a month are clamped to the plan', function () {
    $plan = new InstallmentSchedule(scheduleMonth('2027-01'), 10);

    expect($plan->dueUpTo(scheduleMonth('2026-06')))->toBe(0);
    expect($plan->dueUpTo(scheduleMonth('2027-04')))->toBe(4);
    expect($plan->dueUpTo(scheduleMonth('2031-01')))->toBe(10);
});

test('any day inside the month counts as that month', function () {
    $plan = new InstallmentSchedule(scheduleMonth('2027-01'), 3);

    expect($plan->numberIn(CarbonImmutable::parse('2027-02-28')))->toBe(2);
});

test('a single installment plan', function () {
    $plan = new InstallmentSchedule(scheduleMonth('2027-05'), 1);

    expect($plan->lastMonth()->format('Y-m'))->toBe('2027-05');
    expect($plan->numberIn(scheduleMonth('2027-05')))->toBe(1);
});
