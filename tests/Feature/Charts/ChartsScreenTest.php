<?php

use App\Enums\InstallmentOrigin;
use App\Models\Bill;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use App\Models\Person;
use App\Models\Subcategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
    $this->travelTo('2027-03-10 10:00:00');
});

test('guests are redirected to login', function () {
    $this->get(route('charts.index'))->assertRedirect(route('login'));
});

test('each month shows the same expenses and income as the month screen', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);
    $home = Subcategory::factory()->create(['category_id' => Category::factory()->create([...$this->mine, 'name' => 'Casa'])->id]);
    Bill::factory()->paid(15000, '2027-02-05')->create([...$this->mine, 'payment_month' => '2027-02-01', 'expected_cents' => 14000, 'subcategory_id' => $home->id]);
    Income::factory()->create([...$this->mine, 'payment_month' => '2027-02-01', 'expected_cents' => 800000]);
    $split = InstallmentPlan::factory()->create([...$this->mine, 'origin' => InstallmentOrigin::InvoiceSplit, 'first_month' => '2027-03-01', 'installments_count' => 3, 'installment_cents' => 32000, 'due_day' => null]);
    $statement = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2027-02-01', 'down_payment_cents' => 30000, 'split_plan_id' => $split->id]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 100000, 'subcategory_id' => $home->id]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 5000, 'subcategory_id' => null]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 20000, 'reimbursed_by_id' => Person::factory()->create($this->mine)->id]);

    $summary = null;
    $this->actingAs($this->user)
        ->get(route('months.show', '2027-02'))
        ->assertInertia(function (Assert $page) use (&$summary) {
            $summary = $page->toArray()['props']['summary'];
        });

    $this->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('charts/Index')
            ->where('series', [
                ['key' => "category-{$home->category_id}", 'name' => 'Casa'],
                ['key' => 'uncategorized', 'name' => 'Sem categoria'],
            ])
            ->where('months', [[
                'month' => '2027-02',
                'incomeCents' => $summary['incomeCents'],
                'expensesCents' => $summary['expensesCents'],
                'seriesCents' => [115000, 5000],
            ]]));
});

test('the curve covers the last six opened months up to the current one', function () {
    foreach (['2026-08', '2026-09', '2026-10', '2026-11', '2026-12', '2027-01', '2027-02', '2027-03', '2027-04'] as $month) {
        PaymentMonth::factory()->create([...$this->mine, 'payment_month' => "{$month}-01"]);
    }

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('months', fn ($months) => collect($months)->pluck('month')->all() === ['2026-10', '2026-11', '2026-12', '2027-01', '2027-02', '2027-03']));
});

test('past the four biggest categories the rest share "Outras", archived ones included', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);
    $amounts = [60000, 50000, 40000, 30000, 20000, 10000];

    foreach ($amounts as $index => $cents) {
        $category = Category::factory()->create([...$this->mine, 'name' => "Categoria {$index}"]);
        Bill::factory()->create([...$this->mine, 'payment_month' => '2027-03-01', 'expected_cents' => $cents, 'subcategory_id' => Subcategory::factory()->create(['category_id' => $category->id])->id]);
    }

    $category->update(['archived_at' => now()]);

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('series', fn ($series) => collect($series)->pluck('name')->all() === ['Categoria 0', 'Categoria 1', 'Categoria 2', 'Categoria 3', 'Outras'])
            ->where('months.0.seriesCents', [60000, 50000, 40000, 30000, 30000])
            ->where('months.0.expensesCents', array_sum($amounts)));
});

test('another account\'s months never reach the charts', function () {
    $other = User::factory()->create();
    PaymentMonth::factory()->create(['account_id' => $other->account_id, 'payment_month' => '2027-03-01']);
    Income::factory()->create(['account_id' => $other->account_id, 'payment_month' => '2027-03-01']);

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('months', [])
            ->where('series', [])
            ->where('comparison', null)
            ->where('expensiveItems', [])
            ->where('savings', null)
            ->where('topCategory', null)
            ->where('month', null)
            ->where('openedMonths', []));
});

test('the selected month is compared with the one before, by category and by subcategory', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);
    $home = Category::factory()->create([...$this->mine, 'name' => 'Casa', 'position' => 1]);
    $fun = Category::factory()->create([...$this->mine, 'name' => 'Lazer', 'position' => 2]);
    $subcategory = fn (Category $category, string $name) => Subcategory::factory()->create(['category_id' => $category->id, 'name' => $name]);
    $groceries = $subcategory($home, 'Supermercado');
    $power = $subcategory($home, 'Energia');
    $water = $subcategory($home, 'Água');
    $rent = $subcategory($home, 'Aluguel');
    $restaurants = $subcategory($fun, 'Restaurantes');
    $bill = fn (Subcategory $subcategory, string $month, int $cents) => Bill::factory()->create([...$this->mine, 'payment_month' => "{$month}-01", 'subcategory_id' => $subcategory->id, 'expected_cents' => $cents]);

    $bill($groceries, '2027-02', 100000);
    $bill($groceries, '2027-03', 150000);
    $bill($power, '2027-02', 20000);
    $bill($power, '2027-03', 30000);
    $bill($water, '2027-02', 10000);
    $bill($water, '2027-03', 15000);
    $bill($rent, '2027-02', 200000);
    $bill($rent, '2027-03', 201000);
    $bill($restaurants, '2027-02', 40000);
    $bill($restaurants, '2027-03', 25000);
    $statement = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 900000, 'subcategory_id' => $restaurants->id, 'reimbursed_by_id' => Person::factory()->create($this->mine)->id]);

    $change = fn (Subcategory|Category $model, string $name, ?string $categoryName, int $now, int $before) => [
        'key' => ($model instanceof Category ? 'category-' : 'subcategory-').$model->id,
        'name' => $name,
        'categoryName' => $categoryName,
        'currentCents' => $now,
        'previousCents' => $before,
    ];

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('comparison.previousMonth', '2027-02')
            ->where('comparison.categories', [
                $change($home, 'Casa', null, 396000, 330000),
                $change($fun, 'Lazer', null, 25000, 40000),
            ])
            ->where('comparison.risingSubcategories', [
                $change($groceries, 'Supermercado', 'Casa', 150000, 100000),
                $change($power, 'Energia', 'Casa', 30000, 20000),
                $change($water, 'Água', 'Casa', 15000, 10000),
            ])
            ->where('comparison.subcategoriesByCategory', [
                "category-{$home->id}" => [
                    $change($groceries, 'Supermercado', 'Casa', 150000, 100000),
                    $change($power, 'Energia', 'Casa', 30000, 20000),
                    $change($water, 'Água', 'Casa', 15000, 10000),
                    $change($rent, 'Aluguel', 'Casa', 201000, 200000),
                ],
                "category-{$fun->id}" => [
                    $change($restaurants, 'Restaurantes', 'Lazer', 25000, 40000),
                ],
            ]));
});

test('without the month before open there is no comparison', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-01-01']);
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('comparison', null));
});

test('the selected month lists its most expensive bills and card charges, third parties out', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);
    $groceries = Subcategory::factory()->create(['category_id' => Category::factory()->create($this->mine)->id, 'name' => 'Supermercado']);

    foreach (range(1, 7) as $index) {
        Bill::factory()->create([...$this->mine, 'payment_month' => '2027-03-01', 'name' => "Conta {$index}", 'subcategory_id' => $groceries->id, 'expected_cents' => $index * 10000]);
    }

    $rent = Bill::factory()->paid(250000, '2027-03-05')->create([...$this->mine, 'payment_month' => '2027-03-01', 'name' => 'Aluguel', 'subcategory_id' => $groceries->id, 'expected_cents' => 1000]);
    Bill::factory()->create([...$this->mine, 'payment_month' => '2027-02-01', 'name' => 'Mês anterior', 'expected_cents' => 900000]);
    $statement = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);
    $market = CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'description' => 'MERCADO', 'amount_cents' => 80000, 'subcategory_id' => null]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 700000, 'reimbursed_by_id' => Person::factory()->create($this->mine)->id]);

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('expensiveItems', fn ($items) => count($items) === 8
                && $items[0] === ['key' => "bill-{$rent->id}", 'name' => 'Aluguel', 'subcategoryName' => 'Supermercado', 'isCard' => false, 'cents' => 250000]
                && $items[1] === ['key' => "card-transaction-{$market->id}", 'name' => 'MERCADO', 'subcategoryName' => 'Sem categoria', 'isCard' => true, 'cents' => 80000]
                && collect($items)->pluck('cents')->last() === 20000));
});

test('where to save lists the subcategories above their average of the three months before', function () {
    foreach (['2026-11', '2026-12', '2027-01', '2027-02', '2027-03'] as $month) {
        PaymentMonth::factory()->create([...$this->mine, 'payment_month' => "{$month}-01"]);
    }

    $home = Category::factory()->create([...$this->mine, 'name' => 'Casa']);
    $subcategory = fn (string $name) => Subcategory::factory()->create(['category_id' => $home->id, 'name' => $name]);
    $groceries = $subcategory('Supermercado');
    $power = $subcategory('Energia');
    $rent = $subcategory('Aluguel');
    $bill = fn (Subcategory $subcategory, string $month, int $cents) => Bill::factory()->create([...$this->mine, 'payment_month' => "{$month}-01", 'subcategory_id' => $subcategory->id, 'expected_cents' => $cents]);

    $bill($groceries, '2026-11', 900000);
    $bill($groceries, '2026-12', 100000);
    $bill($groceries, '2027-01', 100000);
    $bill($groceries, '2027-02', 130000);
    $bill($groceries, '2027-03', 150000);
    $bill($power, '2027-01', 30000);
    $bill($power, '2027-03', 25000);
    $bill($rent, '2026-12', 200000);
    $bill($rent, '2027-01', 200000);
    $bill($rent, '2027-02', 200000);
    $bill($rent, '2027-03', 200000);
    $statement = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 500000, 'subcategory_id' => null]);

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('savings', [
                'historyMonthsCount' => 3,
                'items' => [
                    ['key' => "subcategory-{$groceries->id}", 'name' => 'Supermercado', 'categoryName' => 'Casa', 'currentCents' => 150000, 'averageCents' => 110000],
                    ['key' => "subcategory-{$power->id}", 'name' => 'Energia', 'categoryName' => 'Casa', 'currentCents' => 25000, 'averageCents' => 10000],
                ],
            ]));
});

test('with only one opened month there is nothing to save against', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('savings', null));
});

test('the period and the month come from the query string', function () {
    foreach (['2026-08', '2026-09', '2026-10', '2026-11', '2026-12', '2027-01', '2027-04'] as $month) {
        PaymentMonth::factory()->create([...$this->mine, 'payment_month' => "{$month}-01"]);
    }

    $this->actingAs($this->user)
        ->get(route('charts.index', ['period' => 3, 'month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('period', 3)
            ->where('month', '2026-12')
            ->where('openedMonths', ['2027-04', '2027-01', '2026-12', '2026-11', '2026-10', '2026-09', '2026-08'])
            ->where('months', fn ($months) => collect($months)->pluck('month')->all() === ['2026-10', '2026-11', '2026-12'])
            ->where('comparison.previousMonth', '2026-11')
            ->where('savings.historyMonthsCount', 3));

    $this->get(route('charts.index', ['month' => '2027-04']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('period', 6)
            ->where('month', '2027-04'));
});

test('a month the account has not opened falls back to the latest one up to today', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);
    PaymentMonth::factory()->create(['account_id' => User::factory()->create()->account_id, 'payment_month' => '2027-01-01']);

    $this->actingAs($this->user)
        ->get(route('charts.index', ['month' => '2027-01']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('month', '2027-02')
            ->where('openedMonths', ['2027-02']));
});

test('an unknown period or a malformed month is refused', function (array $query, string $field) {
    $this->actingAs($this->user)
        ->get(route('charts.index', $query))
        ->assertSessionHasErrors($field);
})->with([
    'period' => [['period' => 5], 'period'],
    'month' => [['month' => '2027-13'], 'month'],
]);

test('the highlights name the category that cost the most in the month', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-03-01']);
    $category = fn (string $name, int $cents) => Bill::factory()->create([...$this->mine, 'payment_month' => '2027-03-01', 'expected_cents' => $cents, 'subcategory_id' => Subcategory::factory()->create(['category_id' => Category::factory()->create([...$this->mine, 'name' => $name])->id])->id]);
    $category('Casa', 300000);
    $category('Lazer', 50000);

    $this->actingAs($this->user)
        ->get(route('charts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('topCategory', ['name' => 'Casa', 'cents' => 300000]));
});
