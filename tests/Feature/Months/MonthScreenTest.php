<?php

use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\PaymentSource;
use App\Models\Person;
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
            // A paid invoice counts its own transactions in the forecast; the paid value only in the realized balance.
            ->where('summary.expensesCents', 49877 + 21000 + 10000)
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
            ->where('expenseGroups.0.key', "category-{$first->id}")
            ->where('expenseGroups.0.bills', fn ($bills) => collect($bills)->pluck('name')->all() === ['A1', 'A2'])
            ->where('expenseGroups.1.bills.0.name', 'B1'));
});

test('card spending joins the category blocks without third parties, and the invoice keeps the full value', function () {
    $category = Category::factory()->create([...$this->mine, 'position' => 0]);
    $groceries = Subcategory::factory()->create(['category_id' => $category->id, 'name' => 'Supermercado']);
    $child = Person::factory()->create([...$this->mine, 'name' => 'Filho']);
    $friend = Person::factory()->create([...$this->mine, 'name' => 'Pessoa A']);
    $statement = CardStatement::factory()->create([...$this->mine, 'payment_source_id' => PaymentSource::factory()->creditCard()->create([...$this->mine, 'name' => 'Nubank'])->id]);
    $transaction = fn (int $cents, array $attributes = []) => CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => $cents, ...$attributes]);
    $transaction(30000, ['subcategory_id' => $groceries->id]);
    $transaction(-1000, ['subcategory_id' => $groceries->id]);
    $transaction(5000, ['subcategory_id' => $groceries->id, 'person_id' => $child->id]);
    $transaction(8000, ['subcategory_id' => $groceries->id, 'reimbursed_by_id' => $friend->id]);
    $transaction(2000);
    Bill::factory()->create([...$this->mine, 'subcategory_id' => $groceries->id, 'expected_cents' => 10000]);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('expenseGroups.0.name', $category->name)
            ->has('expenseGroups.0.bills', 1)
            ->where('expenseGroups.0.cardSpending', fn ($rows) => collect($rows)->map(fn ($row) => [$row['subcategoryName'], $row['personName'], $row['cardName'], $row['totalCents'], $row['transactionsCount']])->all() === [
                ['Supermercado', null, 'Nubank', 29000, 2],
                ['Supermercado', 'Filho', 'Nubank', 5000, 1],
            ])
            ->where('expenseGroups.0.cardSpending.0.transactions', fn ($transactions) => collect($transactions)->pluck('amountCents')->sort()->values()->all() === [-1000, 30000])
            ->has('expenseGroups.0.cardSpending.1.transactions', 1)
            ->where('expenseGroups.0.cardSpending.0.status', 'pending')
            ->where('expenseGroups.0.totalCents', 10000 + 29000 + 5000)
            ->where('expenseGroups.1.name', 'Sem categoria')
            ->where('expenseGroups.1.totalCents', 2000)
            ->where('statements.0.totalCents', 44000)
            ->where('statements.0.thirdPartyCents', 8000)
            ->where('statements.0.mineCents', 36000)
            ->where('statements.0.thirdParties', [['personName' => 'Pessoa A', 'totalCents' => 8000, 'transactionsCount' => 1]])
            ->where('summary.expensesCents', 10000 + 36000));
});

test('a month with card spending and no bills shows its category block', function () {
    $groceries = Subcategory::factory()->create(['category_id' => Category::factory()->create($this->mine)->id]);
    CardTransaction::factory()->create([...$this->mine, 'subcategory_id' => $groceries->id, 'amount_cents' => 4000]);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('expenseGroups', 1)
            ->where('expenseGroups.0.totalCents', 4000));
});

test('a split invoice counts my part minus what was left for the next months', function () {
    $statement = CardStatement::factory()->create($this->mine);
    $friend = Person::factory()->create($this->mine);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 100000]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 20000, 'reimbursed_by_id' => $friend->id]);
    $plan = InstallmentPlan::factory()->create($this->mine);
    $statement->update(['down_payment_cents' => 30000, 'split_plan_id' => $plan->id]);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statements.0.deferredCents', 120000 - 30000)
            ->where('statements.0.monthExpenseCents', 100000 - 90000)
            ->where('expenseGroups.0.totalCents', 100000)
            ->where('summary.expensesCents', 100000 - 90000));
});

test('the month expenses equal the blocks on screen minus what split invoices defer', function () {
    $statement = CardStatement::factory()->create($this->mine);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 50000]);
    $statement->update(['down_payment_cents' => 10000, 'split_plan_id' => InstallmentPlan::factory()->create($this->mine)->id]);
    Bill::factory()->create([...$this->mine, 'expected_cents' => 7000]);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page->where('summary.expensesCents', fn ($expenses) => $expenses === collect($page->toArray()['props']['expenseGroups'])->sum('totalCents') - collect($page->toArray()['props']['statements'])->sum('deferredCents')));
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
    CardTransaction::factory()->create(['account_id' => $other->account_id]);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isOpen', false)
            ->has('bills', 0)
            ->has('statements', 0)
            ->has('expenseGroups', 0)
            ->has('incomes', 0)
            ->where('summary.incomeCents', 0));
});
