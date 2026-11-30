<?php

use App\Enums\ReceivableStatus;
use App\Support\Receivables\AllocatedDebt;
use App\Support\Receivables\Debt;
use App\Support\Receivables\RepaymentAllocation;
use Carbon\CarbonImmutable;

/**
 * @param  list<Debt>  $debts
 * @return list<array{int, ReceivableStatus}>
 */
function allocate(array $debts, int $repaidCents, string $today = '2027-06-15'): array
{
    return array_map(
        fn (AllocatedDebt $allocated) => [$allocated->receivedCents, $allocated->status],
        RepaymentAllocation::allocate($debts, $repaidCents, CarbonImmutable::parse($today)),
    );
}

test('nothing paid leaves every debt pending', function () {
    expect(allocate([new Debt(21340), new Debt(18000)], 0))
        ->toBe([[0, ReceivableStatus::Pending], [0, ReceivableStatus::Pending]]);
});

test('a repayment pays off the oldest debt first and the rest goes to the next one', function () {
    expect(allocate([new Debt(21340), new Debt(18000)], 30000))
        ->toBe([[21340, ReceivableStatus::Received], [8660, ReceivableStatus::Partial]]);
});

test('an exact payoff receives everything', function () {
    expect(allocate([new Debt(21340), new Debt(18000)], 39340))
        ->toBe([[21340, ReceivableStatus::Received], [18000, ReceivableStatus::Received]]);
});

test('a loan past its agreed date with money open is overdue, even when partly paid', function () {
    $loan = new Debt(100000, CarbonImmutable::parse('2027-05-30'));

    expect(allocate([$loan], 40000))->toBe([[40000, ReceivableStatus::Overdue]]);
    expect(allocate([$loan], 0))->toBe([[0, ReceivableStatus::Overdue]]);
    expect(allocate([$loan], 100000))->toBe([[100000, ReceivableStatus::Received]]);
    expect(allocate([$loan], 0, '2027-05-30'))->toBe([[0, ReceivableStatus::Pending]]);
});

test('a refund that leaves a month negative is credit for the other debts', function () {
    expect(allocate([new Debt(10000), new Debt(-2500)], 5000))
        ->toBe([[7500, ReceivableStatus::Partial], [-2500, ReceivableStatus::Received]]);
});

test('paying more than owed (after a debt was removed) stops at the debts', function () {
    expect(allocate([new Debt(10000)], 25000))->toBe([[10000, ReceivableStatus::Received]]);
});
