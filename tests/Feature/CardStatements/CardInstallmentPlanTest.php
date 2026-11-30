<?php

use App\Enums\InstallmentOrigin;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use App\Models\PaymentSource;
use App\Models\Person;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
    $this->card = PaymentSource::factory()->creditCard()->create($this->mine);
    foreach (['2027-01-01', '2027-02-01', '2027-03-01'] as $month) {
        PaymentMonth::factory()->create([...$this->mine, 'payment_month' => $month]);
    }
});

function importParcels(string $month, string $lines, ?int $cardId = null): TestResponse
{
    return test()->actingAs(test()->user)->post(route('card-statements.store', $month), [
        'payment_source_id' => $cardId ?? test()->card->id,
        'file' => UploadedFile::fake()->createWithContent('fatura.csv', "date,title,amount\n{$lines}"),
    ]);
}

test('parcels 1/3, 2/3 and 3/3 on three invoices make one card plan', function () {
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"50,01\"\n")->assertSessionHasNoErrors();
    importParcels('2027-02', "2027-01-08,Loja Exemplo - Parcela 2/3,\"50,00\"\n");
    importParcels('2027-03', "2027-02-08,Loja Exemplo - Parcela 3/3,\"50,00\"\n");

    $plan = InstallmentPlan::sole();
    expect($plan)
        ->origin->toBe(InstallmentOrigin::Card)
        ->name->toBe('Loja Exemplo')
        ->description_key->toBe('loja exemplo')
        ->payment_source_id->toBe($this->card->id)
        ->installment_cents->toBe(5001)
        ->installments_count->toBe(3)
        ->subcategory_id->toBeNull()
        ->due_day->toBeNull();
    expect($plan->first_month->toDateString())->toBe('2027-01-01');
    expect($plan->cardTransactions()->count())->toBe(3);
});

test('a plan first seen at parcel 2/5 starts one month earlier', function () {
    importParcels('2027-02', "2027-01-08,Loja Exemplo - Parcela 2/5,\"80,00\"\n");

    expect(InstallmentPlan::sole()->first_month->toDateString())->toBe('2027-01-01');
});

test('reimporting an invoice creates no new plan', function () {
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"50,00\"\n");
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"50,00\"\n");

    expect(InstallmentPlan::count())->toBe(1);
});

test('two purchases with the same description and parcel are told apart by amount', function () {
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"101,47\"\n2026-12-28,Loja Exemplo - Parcela 1/3,\"68,98\"\n");
    importParcels('2027-02', "2027-01-08,Loja Exemplo - Parcela 2/3,\"68,96\"\n2027-01-08,Loja Exemplo - Parcela 2/3,\"101,45\"\n");

    expect(InstallmentPlan::count())->toBe(2);
    foreach (InstallmentPlan::all() as $plan) {
        expect($plan->cardTransactions()->pluck('amount_cents')->sort()->values()->all())
            ->toBe($plan->installment_cents === 10147 ? [10145, 10147] : [6896, 6898]);
    }
});

test('two identical purchases on one invoice stay two plans', function () {
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/2,\"30,00\"\n2026-12-20,Loja Exemplo - Parcela 1/2,\"30,00\"\n");
    importParcels('2027-02', "2027-01-08,Loja Exemplo - Parcela 2/2,\"30,00\"\n2027-01-08,Loja Exemplo - Parcela 2/2,\"30,00\"\n");

    expect(InstallmentPlan::count())->toBe(2);
    expect(InstallmentPlan::all()->map(fn (InstallmentPlan $plan) => $plan->cardTransactions()->count())->all())->toBe([2, 2]);
});

test('another card or another month start makes another plan', function () {
    $other = PaymentSource::factory()->creditCard()->create($this->mine);
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"50,00\"\n");

    importParcels('2027-02', "2027-01-08,Loja Exemplo - Parcela 2/3,\"50,00\"\n", $other->id);
    importParcels('2027-03', "2027-02-08,Loja Exemplo - Parcela 2/3,\"50,00\"\n");

    expect(InstallmentPlan::count())->toBe(3);
});

test('categorizing a parcel categorizes its plan, and the next parcel follows the plan', function () {
    $subcategory = Subcategory::factory()->create(['category_id' => Category::factory()->create($this->mine)->id]);
    $friend = Person::factory()->create($this->mine);
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"50,00\"\n");

    $this->patch(route('card-transactions.categorize'), [
        'ids' => [CardTransaction::sole()->id],
        'subcategory_id' => $subcategory->id,
        'reimbursed_by_id' => $friend->id,
    ])->assertSessionHasNoErrors();
    expect(InstallmentPlan::sole()->subcategory_id)->toBe($subcategory->id);

    importParcels('2027-02', "2027-01-08,Loja Exemplo - Parcela 2/3,\"50,00\"\n")
        ->assertInertiaFlash('import', ['imported' => 1, 'linked' => 1, 'duplicates' => 0]);

    expect(CardTransaction::where('posted_on', '2027-01-08')->sole())
        ->subcategory_id->toBe($subcategory->id)
        ->reimbursed_by_id->toBe($friend->id)
        ->is_from_link->toBeTrue();
});

test('a refund or a line without parcels never makes a plan', function () {
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"- 50,00\"\n2026-12-21,Loja Exemplo,\"50,00\"\n");

    expect(InstallmentPlan::count())->toBe(0);
});

test('undoing a month opening removes the card plans left without parcels', function () {
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"50,00\"\n");
    importParcels('2027-02', "2027-01-08,Outra Loja - Parcela 1/2,\"20,00\"\n");

    $this->delete(route('months.destroy', '2027-02'))->assertSessionHasNoErrors();

    expect(InstallmentPlan::pluck('name')->all())->toBe(['Loja Exemplo']);
});

test('the registry lists a card plan that is not categorized yet', function () {
    importParcels('2027-01', "2026-12-20,Loja Exemplo - Parcela 1/3,\"50,00\"\n");

    $this->get(route('installment-plans.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('plans.0.name', 'Loja Exemplo')
            ->where('plans.0.origin', 'card')
            ->where('plans.0.classification', null));
});

test('another account\'s plan is never matched', function () {
    $other = User::factory()->create();
    InstallmentPlan::factory()->card('loja exemplo')->create([
        'account_id' => $other->account_id,
        'installment_cents' => 5000,
        'installments_count' => 3,
        'first_month' => '2027-01-01',
        'payment_source_id' => PaymentSource::factory()->creditCard()->create(['account_id' => $other->account_id])->id,
    ]);

    importParcels('2027-02', "2027-01-08,Loja Exemplo - Parcela 2/3,\"50,00\"\n");

    expect(InstallmentPlan::count())->toBe(1);
    expect(InstallmentPlan::withoutGlobalScopes()->count())->toBe(2);
});
