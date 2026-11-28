<?php

use App\Actions\Bills\PayDueAutoDebitsAction;
use App\Enums\PaymentKind;
use App\Models\Bill;
use App\Models\PaymentSource;
use App\Models\User;
use App\Support\Tenancy\CurrentAccount;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo('2027-01-10 06:00:00');
    $this->user = User::factory()->create();
    $this->autoDebit = PaymentSource::factory()->create(['account_id' => $this->user->account_id, 'kind' => PaymentKind::AutoDebit]);
});

function autoDebitBill(array $attributes = []): Bill
{
    return Bill::factory()->create([
        'account_id' => test()->user->account_id,
        'payment_source_id' => test()->autoDebit->id,
        'expected_cents' => 25000,
        ...$attributes,
    ]);
}

test('auto-debit bills due up to today are paid on their due date', function () {
    $dueToday = autoDebitBill(['due_date' => '2027-01-10']);
    $missedDay = autoDebitBill(['due_date' => '2027-01-03']);
    $future = autoDebitBill(['due_date' => '2027-01-11']);
    $boleto = Bill::factory()->create(['account_id' => $this->user->account_id, 'due_date' => '2027-01-05']);

    $this->artisan('bills:pay-auto-debits')->expectsOutput('2 auto-debit bill(s) marked as paid.')->assertSuccessful();

    foreach ([$dueToday, $missedDay] as $bill) {
        $bill->refresh();
        expect($bill->paid_cents)->toBe(25000);
        expect($bill->paid_on->toDateString())->toBe($bill->due_date->toDateString());
    }
    expect($future->refresh()->paid_on)->toBeNull();
    expect($boleto->refresh()->paid_on)->toBeNull();
});

test('a bill already paid by hand is left as it is', function () {
    $bill = autoDebitBill(['due_date' => '2027-01-05', 'paid_cents' => 24000, 'paid_on' => '2027-01-04']);

    $this->artisan('bills:pay-auto-debits')->assertSuccessful();

    $bill->refresh();
    expect($bill->paid_cents)->toBe(24000);
    expect($bill->paid_on->toDateString())->toBe('2027-01-04');
});

test('an undone auto-debit is not paid again the next day', function () {
    $bill = autoDebitBill(['due_date' => '2027-01-10']);
    $this->artisan('bills:pay-auto-debits');

    $this->actingAs($this->user)
        ->patch(route('bills.paid', $bill), ['paid' => null, 'paid_on' => null])
        ->assertSessionHasNoErrors();
    $this->travelTo('2027-01-11 06:00:00');
    $this->artisan('bills:pay-auto-debits');

    expect($bill->refresh()->paid_on)->toBeNull();
});

test('every account is processed, each one inside its own scope', function () {
    $other = User::factory()->create();
    $otherSource = PaymentSource::factory()->create(['account_id' => $other->account_id, 'kind' => PaymentKind::AutoDebit]);
    $mine = autoDebitBill(['due_date' => '2027-01-10']);
    $theirs = Bill::factory()->create(['account_id' => $other->account_id, 'payment_source_id' => $otherSource->id, 'due_date' => '2027-01-10']);

    $this->artisan('bills:pay-auto-debits')->expectsOutput('2 auto-debit bill(s) marked as paid.');

    expect(Bill::withoutGlobalScopes()->whereKey([$mine->id, $theirs->id])->whereNotNull('paid_on')->count())->toBe(2);
});

test('the action only pays bills of the account it runs for', function () {
    $other = User::factory()->create();
    $otherSource = PaymentSource::factory()->create(['account_id' => $other->account_id, 'kind' => PaymentKind::AutoDebit]);
    $theirs = Bill::factory()->create(['account_id' => $other->account_id, 'payment_source_id' => $otherSource->id, 'due_date' => '2027-01-10']);
    $mine = autoDebitBill(['due_date' => '2027-01-10']);

    $paid = app(CurrentAccount::class)->runAs($this->user->account_id, fn () => app(PayDueAutoDebitsAction::class)->handle(CarbonImmutable::today()));

    expect($paid)->toBe(1);
    expect($mine->refresh()->paid_on)->not->toBeNull();
    expect($theirs->refresh()->paid_on)->toBeNull();
});

test('the auto-debit run is scheduled', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('bills:pay-auto-debits');
});
