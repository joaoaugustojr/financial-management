<?php

use App\Models\Loan;
use App\Models\Person;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->person = Person::factory()->create(['account_id' => $this->user->account_id]);
    $this->payload = ['debtor_id' => $this->person->id, 'description' => 'Empréstimo', 'amount' => '1.000,00', 'lent_on' => '2027-03-10', 'due_on' => '2027-05-30'];
});

test('a loan is added, edited and deleted', function () {
    $this->actingAs($this->user)
        ->post(route('loans.store'), $this->payload)
        ->assertSessionHasNoErrors();

    $loan = Loan::sole();
    expect($loan->account_id)->toBe($this->user->account_id);
    expect($loan->person_id)->toBe($this->person->id);
    expect($loan->amount_cents)->toBe(100000);
    expect($loan->lent_on->toDateString())->toBe('2027-03-10');
    expect($loan->due_on->toDateString())->toBe('2027-05-30');

    $this->patch(route('loans.update', $loan), [...$this->payload, 'amount' => '800', 'due_on' => null])
        ->assertSessionHasNoErrors();
    $loan->refresh();
    expect($loan->amount_cents)->toBe(80000);
    expect($loan->due_on)->toBeNull();

    $this->delete(route('loans.destroy', $loan))->assertSessionHasNoErrors();
    expect(Loan::count())->toBe(0);
});

test('loan validation', function (array $override, string $field) {
    $this->actingAs($this->user)
        ->post(route('loans.store'), [...$this->payload, ...$override])
        ->assertSessionHasErrors($field);

    expect(Loan::count())->toBe(0);
})->with([
    'no person' => [['debtor_id' => null], 'debtor_id'],
    'no description' => [['description' => ''], 'description'],
    'zero' => [['amount' => '0'], 'amount'],
    'bad money' => [['amount' => '1000.00'], 'amount'],
    'bad date' => [['lent_on' => '10/03/2027'], 'lent_on'],
    'due before lent' => [['due_on' => '2027-03-09'], 'due_on'],
]);

test('guests are sent to login', function () {
    $loan = Loan::factory()->create(['account_id' => $this->user->account_id]);

    $this->post(route('loans.store'), $this->payload)->assertRedirect(route('login'));
    $this->delete(route('loans.destroy', $loan))->assertRedirect(route('login'));

    expect(Loan::withoutGlobalScopes()->count())->toBe(1);
});

test('another account\'s people and loans are out of reach', function () {
    $other = User::factory()->create();
    $foreignPerson = Person::factory()->create(['account_id' => $other->account_id]);
    $foreign = Loan::factory()->create(['account_id' => $other->account_id]);

    $this->actingAs($this->user);

    $this->post(route('loans.store'), [...$this->payload, 'debtor_id' => $foreignPerson->id])->assertSessionHasErrors('debtor_id');
    $this->patch(route('loans.update', $foreign), $this->payload)->assertNotFound();
    $this->delete(route('loans.destroy', $foreign))->assertNotFound();

    expect(Loan::withoutGlobalScopes()->count())->toBe(1);
    expect(Loan::withoutGlobalScopes()->sole()->amount_cents)->toBe(100000);
});
