<?php

use App\Enums\InstallmentOrigin;
use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\RecurringIncome;
use App\Models\Subcategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
});

test('guests are redirected to login', function () {
    $this->get(route('projection.index'))->assertRedirect(route('login'));
});

test('the next five months add the registry, remaining parcels and the card average', function () {
    $this->travelTo('2026-12-10 10:00:00');
    $groceries = Subcategory::factory()->create(['category_id' => Category::factory()->create($this->mine)->id, 'name' => 'Supermercado']);
    $friend = Person::factory()->create($this->mine);

    RecurringIncome::factory()->create([...$this->mine, 'expected_cents' => 1200000, 'starts_month' => '2026-12-01']);
    RecurringBill::factory()->create([...$this->mine, 'expected_cents' => 20000, 'starts_month' => '2026-12-01']);
    RecurringBill::factory()->create([...$this->mine, 'expected_cents' => 9000, 'starts_month' => '2026-12-01', 'reimbursed_by_id' => $friend->id]);
    $plan = InstallmentPlan::factory()->card()->create([...$this->mine, 'name' => 'Loja X', 'installment_cents' => 10000, 'installments_count' => 4, 'first_month' => '2026-11-01']);
    $course = InstallmentPlan::factory()->create([...$this->mine, 'name' => 'Curso', 'installment_cents' => 5000, 'installments_count' => 2, 'first_month' => '2026-12-01']);
    $friendsPlan = InstallmentPlan::factory()->card()->create([...$this->mine, 'installment_cents' => 70000, 'installments_count' => 6, 'first_month' => '2026-12-01']);
    InstallmentPlan::factory()->create([...$this->mine, 'name' => 'Conserto do amigo', 'installment_cents' => 80000, 'installments_count' => 2, 'first_month' => '2026-12-01', 'reimbursed_by_id' => $friend->id]);

    $november = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2026-11-01']);
    $december = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2026-12-01']);
    $charge = fn (CardStatement $statement, int $cents, array $attributes = []) => CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => $cents, 'subcategory_id' => $groceries->id, ...$attributes]);
    $charge($november, 40000);
    $charge($december, 20000);
    $charge($december, 50000, ['reimbursed_by_id' => $friend->id]);
    $charge($december, 10000, ['installment_plan_id' => $plan->id, 'installment_number' => 2, 'installments_count' => 4]);
    $charge($december, 70000, ['installment_plan_id' => $friendsPlan->id, 'installment_number' => 1, 'installments_count' => 6, 'reimbursed_by_id' => $friend->id]);

    $this->actingAs($this->user)
        ->get(route('projection.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('projection/Index')
            ->where('currentMonth', '2026-12')
            ->where('historyMonthsCount', 2)
            ->where('months', fn ($months) => collect($months)->pluck('month')->all() === ['2027-01', '2027-02', '2027-03', '2027-04', '2027-05']
                && $months[0]['incomeCents'] === 1200000
                && $months[0]['expensesCents'] === 20000 + 30000 + 10000 + 5000
                && $months[1]['expensesCents'] === 20000 + 30000 + 10000
                && $months[2]['expensesCents'] === 20000 + 30000
                && $months[0]['accumulatedCents'] === -30000 + 1200000 - 65000)
            ->where('expenseGroups', function ($groups) use ($groceries) {
                $rows = collect($groups)->flatMap(fn ($group) => $group['rows']);
                $groceriesRow = $rows->firstWhere('key', "{$groceries->id}-");

                return $groceriesRow['cells'][0] === ['cents' => 30000, 'isEstimated' => true, 'installment' => null]
                    && $rows->pluck('cells.0.installment')->contains('3/4')
                    && $rows->pluck('cells.1.installment')->contains('4/4')
                    && ! $rows->pluck('cells.0.cents')->contains(70000);
            })
            ->where('endingInstallments', [
                ['id' => $course->id, 'name' => 'Curso', 'lastMonth' => '2027-01', 'installment' => '2/2', 'cents' => 5000],
                ['id' => $plan->id, 'name' => 'Loja X', 'lastMonth' => '2027-02', 'installment' => '4/4', 'cents' => 10000],
            ]));
});

test('without card history the projection has no estimates', function () {
    $this->travelTo('2027-01-10 10:00:00');
    RecurringBill::factory()->create([...$this->mine, 'expected_cents' => 20000]);

    $this->actingAs($this->user)
        ->get(route('projection.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('historyMonthsCount', 0)
            ->where('months.0.expensesCents', 20000)
            ->where('expenseGroups.0.rows.0.cells.0.isEstimated', false));
});

test('an opened month shows the same balance as the month screen', function () {
    $this->travelTo('2027-01-10 10:00:00');
    RecurringBill::factory()->create([...$this->mine, 'expected_cents' => 99900]);
    Bill::factory()->paid(15000, '2027-02-05')->create([...$this->mine, 'payment_month' => '2027-02-01', 'expected_cents' => 14000, 'due_date' => '2027-02-10']);
    Income::factory()->create([...$this->mine, 'payment_month' => '2027-02-01', 'expected_cents' => 800000]);
    $split = InstallmentPlan::factory()->create([...$this->mine, 'origin' => InstallmentOrigin::InvoiceSplit, 'first_month' => '2027-03-01', 'installments_count' => 3, 'installment_cents' => 32000, 'due_day' => null]);
    $statement = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2027-02-01', 'down_payment_cents' => 30000, 'split_plan_id' => $split->id]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 100000]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 20000, 'reimbursed_by_id' => Person::factory()->create($this->mine)->id]);

    $summary = null;
    $this->actingAs($this->user)
        ->get(route('months.show', '2027-02'))
        ->assertInertia(function (Assert $page) use (&$summary) {
            $summary = $page->toArray()['props']['summary'];
        });

    $this->get(route('projection.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('months.0.isOpen', true)
            ->where('months.0.incomeCents', $summary['incomeCents'])
            ->where('months.0.expensesCents', $summary['expensesCents'])
            ->where('months.0.deferredCents', 120000 - 30000));
});

test('another account\'s registry never reaches the projection', function () {
    $this->travelTo('2027-01-10 10:00:00');
    $other = User::factory()->create();
    RecurringIncome::factory()->create(['account_id' => $other->account_id]);
    RecurringBill::factory()->create(['account_id' => $other->account_id]);
    InstallmentPlan::factory()->create(['account_id' => $other->account_id, 'origin' => InstallmentOrigin::Manual]);

    $this->actingAs($this->user)
        ->get(route('projection.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('incomes', [])
            ->where('expenseGroups', [])
            ->where('endingInstallments', [])
            ->where('months.0.balanceCents', 0));
});
