<?php

use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\PaymentSource;
use App\Models\Subcategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2027-01-10 10:00:00');
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
});

test('an opened month shows its bills, incomes and totals', function () {
    $plan = InstallmentPlan::factory()->create([...$this->mine, 'first_month' => '2026-02-01', 'installments_count' => 360]);
    Bill::factory()->create([...$this->mine, 'name' => 'Financiamento', 'installment_plan_id' => $plan->id, 'expected_cents' => 195000, 'due_date' => '2027-01-20']);
    Bill::factory()->paid(9000, '2027-01-05')->create([...$this->mine, 'name' => 'Gás', 'expected_cents' => 12000, 'due_date' => '2027-01-10']);
    Bill::factory()->create([...$this->mine, 'name' => 'Água', 'expected_cents' => 13800, 'due_date' => '2027-01-08']);
    Income::factory()->create([...$this->mine, 'expected_cents' => 1200000, 'received_cents' => 1150000, 'received_on' => '2027-01-05']);
    Income::factory()->create([...$this->mine, 'expected_cents' => 150000]);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('months/Show')
            ->where('month', '2027-01')
            ->where('previousMonth', '2026-12')
            ->where('nextMonth', '2027-02')
            ->where('isOpen', true)
            ->has('bills', 3)
            ->has('incomes', 2)
            ->has('categories')
            ->has('paymentSources')
            ->where('summary', [
                'incomeCents' => 1150000 + 150000,
                'receivedCents' => 1150000,
                'expensesCents' => 195000 + 9000 + 13800,
                'paidCents' => 9000,
                'pendingCount' => 1,
                'overdueCount' => 1,
            ])
            ->where('bills', fn ($bills) => collect($bills)->firstWhere('name', 'Financiamento')['installment'] === '12/360'
                && collect($bills)->firstWhere('name', 'Água')['status'] === 'overdue'
                && collect($bills)->firstWhere('name', 'Gás')['status'] === 'paid'));
});

test('card invoices are listed and counted as bills to pay', function () {
    $nubank = CardStatement::factory()->create([...$this->mine, 'due_date' => '2027-01-15', 'payment_source_id' => PaymentSource::factory()->creditCard()->create([...$this->mine, 'name' => 'Nubank'])->id]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $nubank->id, 'amount_cents' => 50000]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $nubank->id, 'amount_cents' => -123]);
    $paid = CardStatement::factory()->paid(20000, '2027-01-05')->create([...$this->mine, 'due_date' => '2027-01-05', 'payment_source_id' => PaymentSource::factory()->creditCard()->create([...$this->mine, 'name' => 'Banco B'])->id]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $paid->id, 'amount_cents' => 21000]);
    Bill::factory()->create([...$this->mine, 'expected_cents' => 10000, 'due_date' => '2027-01-20']);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statements.0.cardName', 'Banco B')
            ->where('statements.0.status', 'paid')
            ->where('statements.1.cardName', 'Nubank')
            ->where('statements.1.totalCents', 49877)
            ->where('statements.1.transactionsCount', 2)
            ->where('statements.1.status', 'pending')
            ->where('summary.expensesCents', 49877 + 20000 + 10000)
            ->where('summary.paidCents', 20000)
            ->where('summary.pendingCount', 2));
});

test('bills are grouped in category order, then by due date', function () {
    $second = Category::factory()->create([...$this->mine, 'position' => 1]);
    $first = Category::factory()->create([...$this->mine, 'position' => 0]);
    $sub = fn (Category $category) => Subcategory::factory()->create(['category_id' => $category->id])->id;

    Bill::factory()->create([...$this->mine, 'name' => 'B1', 'subcategory_id' => $sub($second), 'due_date' => '2027-01-01']);
    Bill::factory()->create([...$this->mine, 'name' => 'A2', 'subcategory_id' => $sub($first), 'due_date' => '2027-01-20']);
    Bill::factory()->create([...$this->mine, 'name' => 'A1', 'subcategory_id' => $sub($first), 'due_date' => '2027-01-05']);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bills', fn ($bills) => collect($bills)->pluck('name')->all() === ['A1', 'A2', 'B1']));
});

test('a month not opened yet renders empty, ready to be opened', function () {
    $this->actingAs($this->user)
        ->get(route('months.show', '2027-03'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isOpen', false)
            ->has('bills', 0)
            ->where('summary.expensesCents', 0));
});

test('an invalid period is not found', function (string $period) {
    $this->actingAs($this->user)->get("/months/{$period}")->assertNotFound();
})->with(['2027-13', '2027-00', 'abc', '2027-1']);

test('guests are sent to login', function () {
    $this->get(route('months.show', '2027-01'))->assertRedirect(route('login'));
});

test('another account\'s month never shows up', function () {
    $other = User::factory()->create();
    Bill::factory()->create(['account_id' => $other->account_id]);
    Income::factory()->create(['account_id' => $other->account_id]);
    CardStatement::factory()->create(['account_id' => $other->account_id]);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isOpen', false)
            ->has('bills', 0)
            ->has('statements', 0)
            ->has('incomes', 0)
            ->where('summary.incomeCents', 0));
});
