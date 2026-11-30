<?php

use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Income;
use App\Models\PaymentMonth;
use App\Models\RecurringBill;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
});

test('undoing the opening removes the month with its bills, incomes and card invoices, payments included', function () {
    $recurring = RecurringBill::factory()->create($this->mine);
    Bill::factory()->paid()->create([...$this->mine, 'recurring_bill_id' => $recurring->id]);
    Income::factory()->create($this->mine);
    CardTransaction::factory()->create($this->mine);
    $otherMonth = Bill::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);

    $this->actingAs($this->user)
        ->delete(route('months.destroy', '2027-01'))
        ->assertSessionHasNoErrors();

    expect(PaymentMonth::pluck('payment_month')->map->toDateString()->all())->toBe(['2027-02-01']);
    expect(Bill::pluck('id')->all())->toBe([$otherMonth->id]);
    expect(Income::count())->toBe(0);
    expect(CardStatement::count())->toBe(0);
    expect(CardTransaction::count())->toBe(0);
    expect($recurring->fresh())->not->toBeNull();
});

test('the month can be opened again afterwards, picking up registry rows added meanwhile', function () {
    RecurringBill::factory()->create([...$this->mine, 'starts_month' => '2027-01-01']);
    $this->actingAs($this->user)->post(route('months.store'), ['month' => '2027-01']);
    $this->delete(route('months.destroy', '2027-01'));
    RecurringBill::factory()->create([...$this->mine, 'starts_month' => '2027-01-01']);

    $this->post(route('months.store'), ['month' => '2027-01'])->assertSessionHasNoErrors();

    expect(Bill::count())->toBe(2);
});

test('a month that was not opened is not found', function () {
    $this->actingAs($this->user)->delete(route('months.destroy', '2027-05'))->assertNotFound();
});

test('guests are sent to login', function () {
    PaymentMonth::factory()->create($this->mine);

    $this->delete(route('months.destroy', '2027-01'))->assertRedirect(route('login'));

    expect(PaymentMonth::withoutGlobalScopes()->count())->toBe(1);
});

test('another account\'s month is never removed', function () {
    $other = User::factory()->create();
    Bill::factory()->create(['account_id' => $other->account_id]);
    Income::factory()->create(['account_id' => $other->account_id]);
    Bill::factory()->create($this->mine);

    $this->actingAs($this->user)->delete(route('months.destroy', '2027-01'))->assertSessionHasNoErrors();

    expect(PaymentMonth::withoutGlobalScopes()->where('account_id', $other->account_id)->count())->toBe(1);
    expect(Bill::withoutGlobalScopes()->where('account_id', $other->account_id)->count())->toBe(1);
    expect(Income::withoutGlobalScopes()->where('account_id', $other->account_id)->count())->toBe(1);
    expect(Bill::count())->toBe(0);
});
