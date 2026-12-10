<?php

use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\DescriptionLink;
use App\Models\PaymentMonth;
use App\Models\PaymentSource;
use App\Models\Person;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
    $category = Category::factory()->create($this->mine);
    $this->groceries = Subcategory::factory()->create(['category_id' => $category->id]);
    $this->pharmacy = Subcategory::factory()->create(['category_id' => $category->id]);
    $this->child = Person::factory()->create($this->mine);
    $this->friend = Person::factory()->create($this->mine);
    $this->statement = CardStatement::factory()->create($this->mine);
});

function cardTransaction(string $description, array $attributes = []): CardTransaction
{
    return CardTransaction::factory()->create([...test()->mine, 'card_statement_id' => test()->statement->id, 'description' => $description, ...$attributes]);
}

function categorize(array $ids, array $override = []): TestResponse
{
    return test()->actingAs(test()->user)->patch(route('card-transactions.categorize'), [
        'ids' => $ids,
        'subcategory_id' => test()->groceries->id,
        'person_id' => test()->child->id,
        'reimbursed_by_id' => test()->friend->id,
        ...$override,
    ]);
}

function importInto(string $month, int $cardId, string $csv): TestResponse
{
    return test()->actingAs(test()->user)->post(route('card-statements.store', $month), [
        'payment_source_id' => $cardId,
        'file' => UploadedFile::fake()->createWithContent('fatura.csv', "date,title,amount\n{$csv}"),
    ]);
}

test('categorizing classifies the transactions and remembers each description', function () {
    $first = cardTransaction('Loja Exemplo - Parcela 1/3');
    $second = cardTransaction('LOJA EXEMPLO');
    $other = cardTransaction('Padaria Exemplo');

    categorize([$first->id, $second->id])->assertSessionHasNoErrors();

    foreach ([$first, $second] as $transaction) {
        expect($transaction->refresh())
            ->subcategory_id->toBe($this->groceries->id)
            ->person_id->toBe($this->child->id)
            ->reimbursed_by_id->toBe($this->friend->id)
            ->is_from_link->toBeFalse();
    }
    expect($other->refresh()->subcategory_id)->toBeNull();
    expect(DescriptionLink::sole())
        ->description->toBe('loja exemplo')
        ->subcategory_id->toBe($this->groceries->id)
        ->person_id->toBe($this->child->id)
        ->reimbursed_by_id->toBe($this->friend->id);
});

test('categorizing again replaces the link and leaves rows categorized earlier alone', function () {
    $earlier = cardTransaction('Loja Exemplo');
    $later = cardTransaction('Loja Exemplo');
    categorize([$earlier->id]);

    categorize([$later->id], ['subcategory_id' => $this->pharmacy->id, 'person_id' => null, 'reimbursed_by_id' => null])
        ->assertSessionHasNoErrors();

    expect($earlier->refresh()->subcategory_id)->toBe($this->groceries->id);
    expect(DescriptionLink::sole())
        ->subcategory_id->toBe($this->pharmacy->id)
        ->person_id->toBeNull()
        ->reimbursed_by_id->toBeNull();
});

test('only the fields sent change, and the link waits for a subcategory', function () {
    $transaction = cardTransaction('Loja Exemplo');

    $this->actingAs($this->user)
        ->patch(route('card-transactions.categorize'), ['ids' => [$transaction->id], 'reimbursed_by_id' => $this->friend->id])
        ->assertSessionHasNoErrors();
    expect($transaction->refresh())->subcategory_id->toBeNull()->reimbursed_by_id->toBe($this->friend->id);
    expect(DescriptionLink::count())->toBe(0);

    $this->patch(route('card-transactions.categorize'), ['ids' => [$transaction->id], 'subcategory_id' => $this->groceries->id])
        ->assertSessionHasNoErrors();
    expect($transaction->refresh())->subcategory_id->toBe($this->groceries->id)->reimbursed_by_id->toBe($this->friend->id);
    expect(DescriptionLink::sole())->subcategory_id->toBe($this->groceries->id)->reimbursed_by_id->toBe($this->friend->id);
});

test('clearing the subcategory uncategorizes the rows and forgets their link', function () {
    $transaction = cardTransaction('Loja Exemplo - Parcela 1/3');
    $kept = cardTransaction('Padaria Exemplo');
    categorize([$transaction->id, $kept->id]);

    $this->actingAs($this->user)
        ->patch(route('card-transactions.categorize'), ['ids' => [$transaction->id], 'subcategory_id' => null])
        ->assertSessionHasNoErrors();

    expect($transaction->refresh())->subcategory_id->toBeNull()->person_id->toBe($this->child->id);
    expect(DescriptionLink::sole()->description)->toBe('padaria exemplo');
});

test('a description made only of numbers is categorized without a link', function () {
    $transaction = cardTransaction('123456');

    categorize([$transaction->id])->assertSessionHasNoErrors();

    expect($transaction->refresh()->subcategory_id)->toBe($this->groceries->id);
    expect(DescriptionLink::count())->toBe(0);
});

test('the next import, in any month or card, arrives categorized by the link', function () {
    categorize([cardTransaction('Loja Exemplo - Parcela 1/3')->id]);
    PaymentMonth::factory()->create([...$this->mine, 'payment_month' => '2027-02-01']);
    $card = PaymentSource::factory()->creditCard()->create($this->mine);

    importInto('2027-02', $card->id, "2027-01-20,Loja Exemplo - Parcela 2/3,\"50,00\"\n2027-01-21,Padaria Exemplo,\"9,00\"\n")
        ->assertInertiaFlash('import', ['imported' => 2, 'duplicates' => 0]);

    $statement = CardStatement::where('payment_source_id', $card->id)->sole();
    expect($statement->transactions()->where('description', 'Loja Exemplo - Parcela 2/3')->sole())
        ->subcategory_id->toBe($this->groceries->id)
        ->person_id->toBe($this->child->id)
        ->reimbursed_by_id->toBe($this->friend->id)
        ->is_from_link->toBeTrue();
    expect($statement->transactions()->where('description', 'Padaria Exemplo')->sole())
        ->subcategory_id->toBeNull()
        ->is_from_link->toBeFalse();
});

test('reimporting keeps a categorization made by hand', function () {
    $card = PaymentSource::factory()->creditCard()->create($this->mine);
    importInto('2027-01', $card->id, "2027-01-02,Loja Exemplo,\"10,00\"\n");
    $transaction = CardTransaction::where('description', 'Loja Exemplo')->sole();
    categorize([$transaction->id], ['subcategory_id' => $this->pharmacy->id]);
    DescriptionLink::sole()->update(['subcategory_id' => $this->groceries->id]);

    importInto('2027-01', $card->id, "2027-01-02,Loja Exemplo,\"10,00\"\n")
        ->assertInertiaFlash('import', ['imported' => 0, 'duplicates' => 1]);

    expect($transaction->refresh()->subcategory_id)->toBe($this->pharmacy->id);
});

test('categorization validation', function (Closure $override, string $field) {
    $transaction = cardTransaction('Loja Exemplo');

    categorize([$transaction->id], $override())->assertSessionHasErrors($field);

    expect($transaction->refresh()->subcategory_id)->toBeNull();
    expect(DescriptionLink::count())->toBe(0);
})->with([
    'no transactions' => [fn () => ['ids' => []], 'ids'],
    'unknown subcategory' => [fn () => ['subcategory_id' => 999999], 'subcategory_id'],
    'unknown person' => [fn () => ['person_id' => 999999], 'person_id'],
]);

test('another account\'s transactions, subcategories and people cannot be used', function (Closure $override, string $field) {
    $transaction = cardTransaction('Loja Exemplo');

    categorize([$transaction->id], $override())->assertSessionHasErrors($field);

    expect($transaction->refresh()->subcategory_id)->toBeNull();
})->with([
    'transaction' => [fn () => ['ids' => [CardTransaction::factory()->create()->id]], 'ids.0'],
    'subcategory' => [fn () => ['subcategory_id' => Subcategory::factory()->create()->id], 'subcategory_id'],
    'person' => [fn () => ['person_id' => Person::factory()->create()->id], 'person_id'],
    'reimbursed by' => [fn () => ['reimbursed_by_id' => Person::factory()->create()->id], 'reimbursed_by_id'],
]);

test('another account\'s link never categorizes my import', function () {
    $other = User::factory()->create();
    DescriptionLink::factory()->create(['account_id' => $other->account_id, 'description' => 'loja exemplo']);
    $card = PaymentSource::factory()->creditCard()->create($this->mine);

    importInto('2027-01', $card->id, "2027-01-02,Loja Exemplo,\"10,00\"\n")
        ->assertInertiaFlash('import', ['imported' => 1, 'duplicates' => 0]);

    expect(CardTransaction::where('description', 'Loja Exemplo')->sole()->subcategory_id)->toBeNull();
});

test('guests are sent to login', function () {
    $this->patch(route('card-transactions.categorize'), ['ids' => [1]])->assertRedirect(route('login'));
});
