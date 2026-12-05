<?php

use App\Enums\InstallmentOrigin;
use App\Models\Bill;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use App\Models\PaymentSource;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\RecurringIncome;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
});

function openMonth(string $month): void
{
    test()->actingAs(test()->user)
        ->post(route('months.store'), ['month' => $month])
        ->assertSessionHasNoErrors();
}

test('opening a month copies its recurring bills, installments and recurring incomes', function () {
    $recurring = RecurringBill::factory()->create([...$this->mine, 'name' => 'Energia', 'expected_cents' => 25000, 'due_day' => 15]);
    $plan = InstallmentPlan::factory()->create([...$this->mine, 'name' => 'Financiamento', 'installment_cents' => 95000, 'due_day' => 12]);
    $recurringIncome = RecurringIncome::factory()->create([...$this->mine, 'name' => 'Empresa A', 'expected_cents' => 1200000, 'day_of_month' => 5]);

    openMonth('2027-01');

    expect(PaymentMonth::sole()->payment_month->toDateString())->toBe('2027-01-01');

    $bill = Bill::where('recurring_bill_id', $recurring->id)->sole();
    expect($bill->only(['name', 'subcategory_id', 'person_id', 'payment_source_id', 'expected_cents', 'account_id']))
        ->toBe(['name' => 'Energia', ...$recurring->only(['subcategory_id', 'person_id', 'payment_source_id']), 'expected_cents' => 25000, 'account_id' => $this->user->account_id]);
    expect($bill->payment_month->toDateString())->toBe('2027-01-01');
    expect($bill->due_date->toDateString())->toBe('2027-01-15');
    expect($bill->paid_on)->toBeNull();

    $installment = Bill::where('installment_plan_id', $plan->id)->sole();
    expect($installment->name)->toBe('Financiamento');
    expect($installment->expected_cents)->toBe(95000);
    expect($installment->due_date->toDateString())->toBe('2027-01-12');

    $income = Income::sole();
    expect($income->only(['name', 'expected_cents', 'recurring_income_id']))
        ->toBe(['name' => 'Empresa A', 'expected_cents' => 1200000, 'recurring_income_id' => $recurringIncome->id]);
    expect($income->expected_on->toDateString())->toBe('2027-01-05');
    expect($income->received_on)->toBeNull();
});

test('opening a month again adds only what is missing and keeps what was entered', function () {
    $recurring = RecurringBill::factory()->create($this->mine);
    InstallmentPlan::factory()->create($this->mine);
    RecurringIncome::factory()->create($this->mine);

    openMonth('2027-01');
    Bill::where('recurring_bill_id', $recurring->id)->sole()->update(['paid_cents' => 1234, 'paid_on' => '2027-01-08']);
    $later = RecurringBill::factory()->create($this->mine);
    openMonth('2027-01');

    expect(PaymentMonth::count())->toBe(1);
    expect(Bill::count())->toBe(3);
    expect(Income::count())->toBe(1);
    expect(Bill::where('recurring_bill_id', $recurring->id)->sole()->paid_cents)->toBe(1234);
    expect(Bill::where('recurring_bill_id', $later->id)->exists())->toBeTrue();
});

test('syncing brings unpaid bills up to the registry without touching amounts or paid bills', function () {
    $pix = PaymentSource::factory()->create($this->mine);
    $rent = RecurringBill::factory()->create([...$this->mine, 'name' => 'Aluguel', 'due_day' => 5, 'expected_cents' => 100000]);
    $plan = InstallmentPlan::factory()->create([...$this->mine, 'name' => 'Sofá', 'first_month' => '2027-01-01']);
    $paid = RecurringBill::factory()->create([...$this->mine, 'name' => 'Luz']);

    openMonth('2027-01');
    Bill::where('recurring_bill_id', $rent->id)->sole()->update(['expected_cents' => 95000]);
    Bill::where('recurring_bill_id', $paid->id)->sole()->update(['paid_cents' => 1234, 'paid_on' => '2027-01-08']);
    $rent->update(['name' => 'Aluguel novo', 'payment_source_id' => $pix->id, 'due_day' => 12, 'expected_cents' => 120000]);
    $plan->update(['payment_source_id' => $pix->id]);
    $paid->update(['name' => 'Energia', 'payment_source_id' => $pix->id]);
    openMonth('2027-01');

    $rentBill = Bill::where('recurring_bill_id', $rent->id)->sole();
    expect([$rentBill->name, $rentBill->payment_source_id, $rentBill->due_date->toDateString(), $rentBill->expected_cents])
        ->toBe(['Aluguel novo', $pix->id, '2027-01-12', 95000]);
    expect(Bill::where('installment_plan_id', $plan->id)->sole()->payment_source_id)->toBe($pix->id);
    expect(Bill::where('recurring_bill_id', $paid->id)->sole()->only(['name', 'paid_cents']))->toBe(['name' => 'Luz', 'paid_cents' => 1234]);
    expect(Bill::count())->toBe(3);
});

test('only recurring entries active in the month are copied', function () {
    $included = [
        RecurringBill::factory()->create([...$this->mine, 'starts_month' => '2027-03-01']),
        RecurringBill::factory()->create([...$this->mine, 'starts_month' => '2026-01-01', 'ends_month' => '2027-03-01']),
    ];
    RecurringBill::factory()->create([...$this->mine, 'starts_month' => '2027-04-01']);
    RecurringBill::factory()->create([...$this->mine, 'starts_month' => '2026-01-01', 'ends_month' => '2027-02-01']);
    RecurringBill::factory()->create([...$this->mine, 'starts_month' => '2027-01-01', 'is_active' => false]);
    $includedIncome = RecurringIncome::factory()->create([...$this->mine, 'starts_month' => '2027-01-01', 'ends_month' => '2027-03-01']);
    RecurringIncome::factory()->create([...$this->mine, 'starts_month' => '2027-04-01']);
    RecurringIncome::factory()->create([...$this->mine, 'starts_month' => '2027-01-01', 'is_active' => false]);

    openMonth('2027-03');

    expect(Bill::pluck('recurring_bill_id')->sort()->values()->all())->toBe(collect($included)->pluck('id')->sort()->values()->all());
    expect(Income::pluck('recurring_income_id')->all())->toBe([$includedIncome->id]);
});

test('installments are copied from the first to the last parcel, across the year boundary', function (string $month, bool $isCopied) {
    $plan = InstallmentPlan::factory()->create([...$this->mine, 'first_month' => '2026-11-01', 'installments_count' => 3]);

    openMonth($month);

    expect(Bill::where('installment_plan_id', $plan->id)->exists())->toBe($isCopied);
})->with([
    'before the first' => ['2026-10', false],
    'first parcel' => ['2026-11', true],
    'last parcel, next year' => ['2027-01', true],
    'after the last' => ['2027-02', false],
]);

test('card and invoice-split installments do not become bills', function (InstallmentOrigin $origin) {
    InstallmentPlan::factory()->card()->create([...$this->mine, 'origin' => $origin, 'first_month' => '2027-01-01']);

    openMonth('2027-01');

    expect(Bill::count())->toBe(0);
})->with([InstallmentOrigin::Card, InstallmentOrigin::InvoiceSplit]);

test('recurring bills and manual installments on a card with imported invoices do not become bills', function () {
    $card = PaymentSource::factory()->creditCard()->create($this->mine);
    RecurringBill::factory()->create([...$this->mine, 'payment_source_id' => $card->id, 'starts_month' => '2027-01-01']);
    InstallmentPlan::factory()->create([...$this->mine, 'payment_source_id' => $card->id, 'first_month' => '2027-01-01']);

    openMonth('2027-01');

    expect(Bill::count())->toBe(0);
});

test('without imported invoices they become bills, except what someone pays back', function (bool $isCard) {
    $factory = $isCard ? PaymentSource::factory()->creditCard() : PaymentSource::factory();
    $source = $factory->create([...$this->mine, 'imports_statements' => false]);
    $mother = Person::factory()->create($this->mine);
    RecurringBill::factory()->create([...$this->mine, 'name' => 'Streaming', 'payment_source_id' => $source->id, 'starts_month' => '2027-01-01']);
    InstallmentPlan::factory()->create([...$this->mine, 'name' => 'Seguro', 'payment_source_id' => $source->id, 'first_month' => '2027-01-01']);
    RecurringBill::factory()->create([...$this->mine, 'payment_source_id' => $source->id, 'starts_month' => '2027-01-01', 'reimbursed_by_id' => $mother->id]);
    InstallmentPlan::factory()->create([...$this->mine, 'payment_source_id' => $source->id, 'first_month' => '2027-01-01', 'reimbursed_by_id' => $mother->id]);

    openMonth('2027-01');

    expect(Bill::orderBy('name')->pluck('name')->all())->toBe(['Seguro', 'Streaming']);
})->with(['card' => true, 'boleto' => false]);

test('a due day past the end of the month falls on its last day', function (string $month, string $dueDate) {
    RecurringBill::factory()->create([...$this->mine, 'due_day' => 31, 'starts_month' => '2027-01-01']);
    RecurringIncome::factory()->create([...$this->mine, 'day_of_month' => 31, 'starts_month' => '2027-01-01']);

    openMonth($month);

    expect(Bill::sole()->due_date->toDateString())->toBe($dueDate);
    expect(Income::sole()->expected_on->toDateString())->toBe($dueDate);
})->with([
    'february' => ['2027-02', '2027-02-28'],
    'april' => ['2027-04', '2027-04-30'],
    'january' => ['2027-01', '2027-01-31'],
]);

test('the month must be a valid year and month', function (mixed $month) {
    $this->actingAs($this->user)
        ->post(route('months.store'), ['month' => $month])
        ->assertSessionHasErrors('month');

    expect(PaymentMonth::count())->toBe(0);
})->with(['', '2027-13', '01/2027', '2027-01-15']);

test('guests cannot open a month', function () {
    $this->post(route('months.store'), ['month' => '2027-01'])->assertRedirect(route('login'));

    expect(PaymentMonth::withoutGlobalScopes()->count())->toBe(0);
});

test('opening a month only touches the signed-in account', function () {
    $other = User::factory()->create();
    RecurringBill::factory()->create(['account_id' => $other->account_id]);
    InstallmentPlan::factory()->create(['account_id' => $other->account_id, 'first_month' => '2027-01-01']);
    RecurringIncome::factory()->create(['account_id' => $other->account_id]);
    PaymentMonth::factory()->create(['account_id' => $other->account_id, 'payment_month' => '2027-01-01']);

    openMonth('2027-01');

    expect(PaymentMonth::sole()->account_id)->toBe($this->user->account_id);
    expect(Bill::withoutGlobalScopes()->count())->toBe(0);
    expect(Income::withoutGlobalScopes()->count())->toBe(0);
});
