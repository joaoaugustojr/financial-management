<?php

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Category;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use App\Models\RecurringBill;
use App\Models\RecurringIncome;
use App\Models\Subcategory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('months, bills and incomes are isolated by account', function () {
    $mine = User::factory()->create();
    $other = User::factory()->create();

    Bill::factory()->create(['account_id' => $mine->account_id]);
    Income::factory()->create(['account_id' => $mine->account_id]);
    Bill::factory()->create(['account_id' => $other->account_id]);
    Income::factory()->create(['account_id' => $other->account_id]);

    $this->actingAs($mine);

    expect(PaymentMonth::count())->toBe(1);
    expect(Bill::count())->toBe(1);
    expect(Income::count())->toBe(1);
    expect(PaymentMonth::first()->bills)->toHaveCount(1);
    expect(PaymentMonth::first()->incomes)->toHaveCount(1);
});

test('a month is opened only once per account and always on the first day', function () {
    $month = PaymentMonth::factory()->create();
    PaymentMonth::factory()->create(['payment_month' => $month->payment_month]);

    expect(fn () => PaymentMonth::factory()->create(['account_id' => $month->account_id, 'payment_month' => $month->payment_month]))
        ->toThrow(QueryException::class);
    expect(fn () => PaymentMonth::factory()->create(['payment_month' => '2027-01-15']))
        ->toThrow(QueryException::class);
});

test('a bill or income can only land in a month opened by its own account', function () {
    $bill = Bill::factory()->create();
    $income = Income::factory()->create();
    PaymentMonth::factory()->create(['payment_month' => '2027-02-01']);

    expect(fn () => DB::table('bills')->where('id', $bill->id)->update(['payment_month' => '2027-02-01']))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('incomes')->where('id', $income->id)->update(['payment_month' => '2027-02-01']))
        ->toThrow(QueryException::class);
});

test('a bill cannot point at another account\'s subcategory or origin', function () {
    $bill = Bill::factory()->create();
    $foreignSubcategory = Subcategory::factory()->create(['category_id' => Category::factory()->create()->id]);
    $foreignRecurringBill = RecurringBill::factory()->create();
    $foreignPlan = InstallmentPlan::factory()->create();
    $foreignRecurringIncome = RecurringIncome::factory()->create();
    $income = Income::factory()->create();

    expect(fn () => DB::table('bills')->where('id', $bill->id)->update(['subcategory_id' => $foreignSubcategory->id]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('bills')->where('id', $bill->id)->update(['recurring_bill_id' => $foreignRecurringBill->id]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('bills')->where('id', $bill->id)->update(['installment_plan_id' => $foreignPlan->id]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('incomes')->where('id', $income->id)->update(['recurring_income_id' => $foreignRecurringIncome->id]))
        ->toThrow(QueryException::class);
});

test('deleting a registry row keeps the month\'s own copy', function () {
    $recurringBill = RecurringBill::factory()->create();
    $plan = InstallmentPlan::factory()->create();
    $recurringIncome = RecurringIncome::factory()->create();

    $fromRecurring = Bill::factory()->create(['account_id' => $recurringBill->account_id, 'recurring_bill_id' => $recurringBill->id]);
    $fromPlan = Bill::factory()->create(['account_id' => $plan->account_id, 'installment_plan_id' => $plan->id]);
    $income = Income::factory()->create(['account_id' => $recurringIncome->account_id, 'recurring_income_id' => $recurringIncome->id]);

    $recurringBill->delete();
    $plan->delete();
    $recurringIncome->delete();

    expect($fromRecurring->refresh()->recurring_bill_id)->toBeNull();
    expect($fromPlan->refresh()->installment_plan_id)->toBeNull();
    expect($income->refresh()->recurring_income_id)->toBeNull();
});

test('the same origin is copied into a month only once', function () {
    $recurringBill = RecurringBill::factory()->create();
    $plan = InstallmentPlan::factory()->create(['account_id' => $recurringBill->account_id]);
    $recurringIncome = RecurringIncome::factory()->create(['account_id' => $recurringBill->account_id]);
    $account = ['account_id' => $recurringBill->account_id];

    Bill::factory()->create([...$account, 'recurring_bill_id' => $recurringBill->id]);
    Bill::factory()->create([...$account, 'installment_plan_id' => $plan->id]);
    Income::factory()->create([...$account, 'recurring_income_id' => $recurringIncome->id]);
    Bill::factory()->create([...$account, 'payment_month' => '2027-02-01', 'recurring_bill_id' => $recurringBill->id]);
    Bill::factory()->count(2)->create($account);

    expect(fn () => Bill::factory()->create([...$account, 'recurring_bill_id' => $recurringBill->id]))->toThrow(QueryException::class);
    expect(fn () => Bill::factory()->create([...$account, 'installment_plan_id' => $plan->id]))->toThrow(QueryException::class);
    expect(fn () => Income::factory()->create([...$account, 'recurring_income_id' => $recurringIncome->id]))->toThrow(QueryException::class);
});

test('the database rejects inconsistent bills', function (array $attributes) {
    $bill = Bill::factory()->create();
    $recurringBill = RecurringBill::factory()->create(['account_id' => $bill->account_id]);
    $plan = InstallmentPlan::factory()->create(['account_id' => $bill->account_id]);

    $values = array_map(fn ($value) => match ($value) {
        'recurring' => $recurringBill->id,
        'plan' => $plan->id,
        default => $value,
    }, $attributes);

    expect(fn () => DB::table('bills')->where('id', $bill->id)->update($values))->toThrow(QueryException::class);
})->with([
    'negative expected' => [['expected_cents' => -1]],
    'paid amount without date' => [['paid_cents' => 1000]],
    'paid date without amount' => [['paid_on' => '2027-01-08']],
    'two origins' => [['recurring_bill_id' => 'recurring', 'installment_plan_id' => 'plan']],
    'boleto line with punctuation' => [['boleto_line' => '23790.12345 60000.000000 00000.000000 1 00000000000000']],
    'boleto line too short' => [['boleto_line' => '1234567890']],
]);

test('the database rejects inconsistent incomes', function (array $attributes) {
    $income = Income::factory()->create();

    expect(fn () => DB::table('incomes')->where('id', $income->id)->update($attributes))->toThrow(QueryException::class);
})->with([
    'negative expected' => [['expected_cents' => -1]],
    'received amount without date' => [['received_cents' => 1000]],
    'received date without amount' => [['received_on' => '2027-01-05']],
]);

test('a bill accepts a digits-only boleto line', function () {
    $bill = Bill::factory()->create(['boleto_line' => str_repeat('1', 47)]);

    expect($bill->refresh()->boleto_line)->toHaveLength(47);
});

test('a bill is paid, pending or overdue', function () {
    $today = CarbonImmutable::parse('2027-01-10');

    expect(Bill::factory()->paid()->make(['due_date' => '2027-01-05'])->status($today))->toBe(BillStatus::Paid);
    expect(Bill::factory()->make(['due_date' => '2027-01-10'])->status($today))->toBe(BillStatus::Pending);
    expect(Bill::factory()->make(['due_date' => '2027-01-09'])->status($today))->toBe(BillStatus::Overdue);
});
