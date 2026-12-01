<?php

use App\Models\Category;
use App\Models\PaymentSource;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Subcategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $account = $this->user->account_id;

    $this->subcategory = Subcategory::factory()->for(Category::factory()->create(['account_id' => $account, 'name' => 'Casa']))->create(['name' => 'Energia']);
    $this->source = PaymentSource::factory()->create(['account_id' => $account, 'name' => 'Boleto']);
    $this->person = Person::factory()->create(['account_id' => $account, 'name' => 'Filho']);

    $this->payload = [
        'name' => 'Energia',
        'subcategory_id' => $this->subcategory->id,
        'person_id' => null,
        'payment_source_id' => $this->source->id,
        'expected' => '1.285,40',
        'due_day' => 27,
        'starts_month' => '2027-01',
        'ends_month' => null,
    ];
});

test('a recurring bill is created with money in cents and months as first days', function () {
    $this->actingAs($this->user)
        ->post(route('recurring-bills.store'), $this->payload)
        ->assertSessionHasNoErrors();

    $bill = RecurringBill::withoutGlobalScopes()->sole();

    expect($bill->account_id)->toBe($this->user->account_id);
    expect($bill->expected_cents)->toBe(128540);
    expect($bill->starts_month->toDateString())->toBe('2027-01-01');
    expect($bill->ends_month)->toBeNull();
    expect($bill->is_active)->toBeTrue();
});

test('the page lists bills with their classification and the form options', function () {
    RecurringBill::factory()->create([
        'account_id' => $this->user->account_id,
        'subcategory_id' => $this->subcategory->id,
        'payment_source_id' => $this->source->id,
        'person_id' => $this->person->id,
        'name' => 'Escola',
    ]);

    $this->actingAs($this->user)
        ->get(route('recurring-bills.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('recurring-bills/Index')
            ->has('bills', 1)
            ->where('bills.0.classification.categoryName', 'Casa')
            ->where('bills.0.classification.personName', 'Filho')
            ->has('categories', 1)
            ->has('people', 1)
            ->has('paymentSources', 1));
});

test('recurring bill validation', function (array $override, string $field) {
    $this->actingAs($this->user)
        ->post(route('recurring-bills.store'), [...$this->payload, ...$override])
        ->assertSessionHasErrors($field);
})->with([
    'money with dot decimals' => [['expected' => '1285.40'], 'expected'],
    'missing amount' => [['expected' => ''], 'expected'],
    'day 32' => [['due_day' => 32], 'due_day'],
    'bad month' => [['starts_month' => '2027-13'], 'starts_month'],
    'end before start' => [['ends_month' => '2026-12'], 'ends_month'],
    'missing subcategory' => [['subcategory_id' => null], 'subcategory_id'],
]);

test('references from another account are rejected', function (string $field) {
    $other = User::factory()->create()->account_id;
    $foreign = match ($field) {
        'subcategory_id' => Subcategory::factory()->for(Category::factory()->create(['account_id' => $other]))->create()->id,
        'person_id' => Person::factory()->create(['account_id' => $other])->id,
        'payment_source_id' => PaymentSource::factory()->create(['account_id' => $other])->id,
    };

    $this->actingAs($this->user)
        ->post(route('recurring-bills.store'), [...$this->payload, $field => $foreign])
        ->assertSessionHasErrors($field);

    expect(RecurringBill::withoutGlobalScopes()->count())->toBe(0);
})->with(['subcategory_id', 'person_id', 'payment_source_id']);

test('only a bill on a credit card is paid back by someone', function () {
    $card = PaymentSource::factory()->creditCard()->create(['account_id' => $this->user->account_id]);
    $foreignPerson = Person::factory()->create();

    $this->actingAs($this->user)
        ->post(route('recurring-bills.store'), [...$this->payload, 'reimbursed_by_id' => $this->person->id])
        ->assertSessionHasErrors(['reimbursed_by_id' => 'Só o que é pago no cartão de crédito pode ser reembolsado.']);
    $this->post(route('recurring-bills.store'), [...$this->payload, 'payment_source_id' => $card->id, 'reimbursed_by_id' => $foreignPerson->id])
        ->assertSessionHasErrors('reimbursed_by_id');

    $this->post(route('recurring-bills.store'), [...$this->payload, 'payment_source_id' => $card->id, 'reimbursed_by_id' => $this->person->id])
        ->assertSessionHasNoErrors();
    expect(RecurringBill::sole()->reimbursed_by_id)->toBe($this->person->id);
});

test('a bill is updated, paused and deleted, never across accounts', function () {
    $bill = RecurringBill::factory()->create([
        'account_id' => $this->user->account_id,
        'subcategory_id' => $this->subcategory->id,
        'payment_source_id' => $this->source->id,
    ]);
    $foreign = RecurringBill::factory()->create();

    $this->actingAs($this->user)
        ->patch(route('recurring-bills.update', $bill), [...$this->payload, 'person_id' => $this->person->id, 'ends_month' => '2027-12'])
        ->assertSessionHasNoErrors();
    expect($bill->refresh()->person_id)->toBe($this->person->id);
    expect($bill->ends_month->toDateString())->toBe('2027-12-01');

    $this->patch(route('recurring-bills.active', $bill), ['active' => false]);
    expect($bill->refresh()->is_active)->toBeFalse();

    $this->patch(route('recurring-bills.update', $foreign), $this->payload)->assertNotFound();
    $this->delete(route('recurring-bills.destroy', $foreign))->assertNotFound();

    $this->delete(route('recurring-bills.destroy', $bill));
    expect(RecurringBill::find($bill->id))->toBeNull();
    expect(RecurringBill::withoutGlobalScopes()->find($foreign->id))->not->toBeNull();
});
