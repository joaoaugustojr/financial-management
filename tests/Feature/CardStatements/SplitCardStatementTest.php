<?php

use App\Enums\InstallmentOrigin;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use App\Models\PaymentSource;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2027-01-05 10:00:00');
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
    $this->card = PaymentSource::factory()->creditCard()->create([...$this->mine, 'name' => 'Nubank']);
    $this->statement = CardStatement::factory()->create([...$this->mine, 'payment_source_id' => $this->card->id]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $this->statement->id, 'amount_cents' => 400000]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $this->statement->id, 'amount_cents' => 203240]);
    $this->payload = ['down_payment' => '1.500,00', 'installments_count' => 6, 'installment' => '810,00'];
});

function splitStatement(array $override = []): TestResponse
{
    return test()->actingAs(test()->user)->post(route('card-statements.split', test()->statement), [...test()->payload, ...$override]);
}

test('splitting keeps only the down payment this month and plans the parcels from next month', function () {
    splitStatement()->assertSessionHasNoErrors();

    $plan = InstallmentPlan::sole();
    expect($plan)
        ->origin->toBe(InstallmentOrigin::InvoiceSplit)
        ->name->toBe('Fatura Nubank · 2027-01')
        ->payment_source_id->toBe($this->card->id)
        ->installment_cents->toBe(81000)
        ->installments_count->toBe(6)
        ->due_day->toBeNull();
    expect($plan->first_month->toDateString())->toBe('2027-02-01');
    expect($plan->subcategory->name)->toBe('Parcelamento de fatura');
    expect($plan->subcategory->category->name)->toBe('Encargos financeiros');
    expect($this->statement->refresh())->down_payment_cents->toBe(150000)->split_plan_id->toBe($plan->id);

    $this->get(route('months.show', '2027-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statements.0.totalCents', 603240)
            ->where('statements.0.expectedCents', 150000)
            ->where('statements.0.canSplit', false)
            ->where('statements.0.splitSubcategoryName', 'Parcelamento de fatura')
            ->where('statements.0.splitInstallmentsCount', 6)
            ->where('statements.0.splitInstallmentCents', 81000)
            ->where('statements.0.splitFirstMonth', '2027-02-01')
            ->where('statements.0.splitInterestCents', 150000 + 6 * 81000 - 603240)
            ->where('summary.expensesCents', 150000));
});

test('the next split reuses the subcategory of the last one, even after it is renamed', function () {
    splitStatement();
    InstallmentPlan::sole()->subcategory->category->update(['name' => 'Juros e encargos']);
    $next = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2027-02-01', 'payment_source_id' => $this->card->id]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $next->id, 'amount_cents' => 100000]);

    $this->post(route('card-statements.split', $next), [...$this->payload, 'down_payment' => '100,00'])->assertSessionHasNoErrors();

    expect(Category::where('name', 'Encargos financeiros')->count())->toBe(0);
    expect(InstallmentPlan::pluck('subcategory_id')->unique()->count())->toBe(1);
});

test('the next invoice\'s parcel is tied to the split under financial charges', function () {
    splitStatement();
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);

    $this->post(route('card-statements.store', '2027-02'), [
        'payment_source_id' => $this->card->id,
        'file' => UploadedFile::fake()->createWithContent('fatura.csv', "date,title,amount\n2027-01-15,Parcelamento de Fatura (15/Janeiro) - 1/6,\"810,00\"\n2027-01-15,Parcelamento de Fatura (15/Janeiro) - 1/6,\"- 4.532,40\"\n2027-01-20,Mercado Exemplo,\"50,00\"\n"),
    ])->assertInertiaFlash('import', ['imported' => 2, 'duplicates' => 0]);

    $plan = InstallmentPlan::sole();
    $february = CardStatement::where('payment_month', '2027-02-01')->sole();
    expect((int) $february->transactions()->sum('amount_cents'))->toBe(81000 + 5000);
    expect(CardTransaction::where('amount_cents', 81000)->sole())
        ->installment_plan_id->toBe($plan->id)
        ->subcategory_id->toBe($plan->subcategory_id)
        ->is_from_link->toBeTrue();
});

test('undoing the split makes the whole invoice due again', function () {
    splitStatement();

    $this->delete(route('card-statements.unsplit', $this->statement))->assertSessionHasNoErrors();

    expect($this->statement->refresh())->down_payment_cents->toBeNull()->split_plan_id->toBeNull();
    expect(InstallmentPlan::count())->toBe(0);
});

test('undoing the month opening removes its invoice split', function () {
    splitStatement();

    $this->delete(route('months.destroy', '2027-01'))->assertSessionHasNoErrors();

    expect(InstallmentPlan::count())->toBe(0);
});

test('an invoice that cannot be split', function (Closure $setup, array $override) {
    $setup();

    splitStatement($override)->assertSessionHasErrors('down_payment');

    expect(InstallmentPlan::where('origin', InstallmentOrigin::InvoiceSplit)->count())->toBe(0);
})->with([
    'already split' => [fn () => test()->statement->update(['down_payment_cents' => 0, 'split_plan_id' => InstallmentPlan::factory()->create(test()->mine)->id]), []],
    'already paid' => [fn () => test()->statement->update(['paid_cents' => 603240, 'paid_on' => '2027-01-04']), []],
    'down payment covers the invoice' => [fn () => null, ['down_payment' => '6.032,40']],
]);

test('split validation', function (array $override, string $field) {
    splitStatement($override)->assertSessionHasErrors($field);
})->with([
    'no down payment' => [['down_payment' => ''], 'down_payment'],
    'no parcels' => [['installments_count' => 0], 'installments_count'],
    'too many parcels' => [['installments_count' => 61], 'installments_count'],
    'zero parcel' => [['installment' => '0'], 'installment'],
]);

test('another account\'s invoice cannot be split or unsplit', function () {
    $other = CardStatement::factory()->create();

    $this->actingAs($this->user)->post(route('card-statements.split', $other), $this->payload)->assertNotFound();
    $this->delete(route('card-statements.unsplit', $other))->assertNotFound();

    expect(InstallmentPlan::withoutGlobalScopes()->count())->toBe(0);
});

test('guests are sent to login', function () {
    $this->post(route('card-statements.split', $this->statement), $this->payload)->assertRedirect(route('login'));
});
