<?php

use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\PaymentMonth;
use App\Models\PaymentSource;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
    PaymentMonth::factory()->create($this->mine);
    $this->card = PaymentSource::factory()->creditCard(closingDay: 3, dueDay: 31)->create([...$this->mine, 'name' => 'Nubank']);
});

function statementFile(?string $contents = null): UploadedFile
{
    return UploadedFile::fake()->createWithContent('fatura.csv', $contents ?? file_get_contents(__DIR__.'/../../Fixtures/nubank-statement.csv'));
}

function importStatement(array $override = []): TestResponse
{
    return test()->post(route('card-statements.store', '2027-02'), ['payment_source_id' => test()->card->id, 'file' => statementFile(), ...$override]);
}

test('importing creates the card invoice of the month with every transaction of the file', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);

    $this->actingAs($this->user)
        ->post(route('card-statements.store', '2027-02'), ['payment_source_id' => $this->card->id, 'file' => statementFile()])
        ->assertRedirect(route('card-statements.create', ['month' => '2027-02', 'card' => $this->card->id]))
        ->assertInertiaFlash('import', ['imported' => 8, 'duplicates' => 0]);

    $statement = CardStatement::sole();
    expect($statement->payment_month->toDateString())->toBe('2027-02-01');
    expect($statement->due_date->toDateString())->toBe('2027-02-28');
    expect($statement->account_id)->toBe($this->user->account_id);
    expect((int) CardTransaction::sum('amount_cents'))->toBe(140450);
    expect(CardTransaction::where('description', 'Moveis Exemplo - Parcela 9/10')->sole())
        ->installment_number->toBe(9)
        ->installments_count->toBe(10);
});

test('importing the same file again adds nothing, and a fuller export adds only the new rows', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);
    $this->actingAs($this->user);
    importStatement();

    importStatement()->assertInertiaFlash('import', ['imported' => 0, 'duplicates' => 8]);

    $fuller = file_get_contents(__DIR__.'/../../Fixtures/nubank-statement.csv')."2027-01-07,Padaria Exemplo,\"12,00\"\n2027-01-08,Farmacia Exemplo,\"25,00\"\n";
    importStatement(['file' => statementFile($fuller)])->assertInertiaFlash('import', ['imported' => 2, 'duplicates' => 8]);

    expect(CardStatement::count())->toBe(1);
    expect(CardTransaction::where('description', 'Padaria Exemplo')->count())->toBe(3);
});

test('the import screen shows the invoice of the chosen month and card', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);
    $this->actingAs($this->user);
    importStatement();

    $this->get(route('card-statements.create', ['month' => '2027-02', 'card' => $this->card->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('card-statements/Import')
            ->where('months', ['2027-02', '2027-01'])
            ->where('cards.0.name', 'Nubank')
            ->where('month', '2027-02')
            ->where('statement.totalCents', 140450)
            ->where('statement.transactionsCount', 8)
            ->where('statement.dueDate', '2027-02-28')
            ->where('groups', fn ($groups) => collect($groups)->pluck('name')->all() === ['IOF de "Servico Online"', 'IOF de volta de Servico Online', 'Loja Exemplo', 'Loja Exemplo', 'Mercado Exemplo', 'Moveis Exemplo', 'Padaria Exemplo'])
            ->has('groups.2.transactionIds', 1)
            ->where('groups.2.totalCents', 3000)
            ->where('groups.2.installment', '1/3')
            ->where('groups.3.totalCents', 5000)
            ->where('groups.5.installment', '9/10')
            ->where('groups.6.key', 'padaria exemplo')
            ->where('groups.6.dates', ['2027-01-07', '2027-01-07'])
            ->where('groups.6.isCategorized', false)
            ->has('groups.6.transactions', 2)
            ->where('groups.6.transactions.0.totalCents', 1200)
            ->has('groups.6.transactions.0.transactions', 0)
            ->has('categories')
            ->has('people'));

    $this->get(route('card-statements.create', ['month' => '2030-01']))
        ->assertInertia(fn (Assert $page) => $page->where('month', '2027-02')->where('statement.transactionsCount', 8));
});

test('a file that is not a Nubank statement is refused without importing anything', function () {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);

    $this->actingAs($this->user);
    importStatement(['file' => statementFile("data,descricao,valor\n2027-01-07,Padaria,\"18,00\"\n")])
        ->assertSessionHasErrors('file');

    expect(CardStatement::count())->toBe(0);
});

test('import validation', function (Closure $override, string $field) {
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);

    $this->actingAs($this->user);
    importStatement($override())->assertSessionHasErrors($field);

    expect(CardTransaction::count())->toBe(0);
})->with([
    'no file' => [fn () => ['file' => null], 'file'],
    'not a csv' => [fn () => ['file' => UploadedFile::fake()->create('fatura.pdf', 10, 'application/pdf')], 'file'],
    'too big' => [fn () => ['file' => UploadedFile::fake()->create('fatura.csv', 3000, 'text/csv')], 'file'],
    'no card' => [fn () => ['payment_source_id' => null], 'payment_source_id'],
    'not a card' => [fn () => ['payment_source_id' => PaymentSource::factory()->create(test()->mine)->id], 'payment_source_id'],
    'card without imported invoices' => [fn () => ['payment_source_id' => PaymentSource::factory()->creditCard()->create([...test()->mine, 'imports_statements' => false])->id], 'payment_source_id'],
    'archived card' => [fn () => ['payment_source_id' => PaymentSource::factory()->creditCard()->create([...test()->mine, 'archived_at' => now()])->id], 'payment_source_id'],
    'another account\'s card' => [fn () => ['payment_source_id' => PaymentSource::factory()->creditCard()->create()->id], 'payment_source_id'],
]);

test('an invoice goes only into a month opened by the account', function () {
    PaymentMonth::factory()->create(['payment_month' => '2027-02-01']);

    $this->actingAs($this->user);
    importStatement()->assertNotFound();

    expect(CardStatement::withoutGlobalScopes()->count())->toBe(0);
});

test('the import screen never shows another account\'s months, cards or invoice', function () {
    $other = CardStatement::factory()->create(['payment_month' => '2027-03-01']);
    CardTransaction::factory()->create(['account_id' => $other->account_id, 'card_statement_id' => $other->id]);

    $this->actingAs($this->user)
        ->get(route('card-statements.create', ['month' => '2027-03', 'card' => $other->payment_source_id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('months', ['2027-01'])
            ->where('cards', fn ($cards) => collect($cards)->pluck('id')->all() === [$this->card->id])
            ->where('statement', null));
});

test('an invoice is paid and the payment undone', function () {
    $statement = CardStatement::factory()->create([...$this->mine, 'payment_source_id' => $this->card->id]);

    $this->actingAs($this->user)
        ->patch(route('card-statements.paid', $statement), ['amount' => '1.404,50', 'date' => '2027-01-10'])
        ->assertSessionHasNoErrors();
    expect($statement->refresh())->paid_cents->toBe(140450)->paid_on->toDateString()->toBe('2027-01-10');

    $this->patch(route('card-statements.paid', $statement), ['amount' => null, 'date' => null])->assertSessionHasNoErrors();
    expect($statement->refresh())->paid_cents->toBeNull()->paid_on->toBeNull();
});

test('another account\'s invoice cannot be paid', function () {
    $statement = CardStatement::factory()->create();

    $this->actingAs($this->user)
        ->patch(route('card-statements.paid', $statement), ['amount' => '10,00', 'date' => '2027-01-10'])
        ->assertNotFound();

    expect($statement->refresh()->paid_on)->toBeNull();
});

test('guests are sent to login', function () {
    $this->get(route('card-statements.create'))->assertRedirect(route('login'));
    importStatement()->assertRedirect(route('login'));
});
