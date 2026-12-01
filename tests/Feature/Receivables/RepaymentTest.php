<?php

use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\Loan;
use App\Models\Person;
use App\Models\Repayment;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
    $this->person = Person::factory()->create($this->mine);
    $this->payload = ['debtor_id' => $this->person->id, 'amount' => '300,00', 'received_on' => '2027-06-15'];
});

test('a repayment is registered against what the person owes on cards and loans', function () {
    CardTransaction::factory()->create([...$this->mine, 'reimbursed_by_id' => $this->person->id, 'amount_cents' => 21340]);
    CardTransaction::factory()->create([...$this->mine, 'amount_cents' => 99999]);
    Loan::factory()->create([...$this->mine, 'person_id' => $this->person->id, 'amount_cents' => 10000]);

    $this->actingAs($this->user)
        ->post(route('repayments.store'), [...$this->payload, 'amount' => '313,40'])
        ->assertSessionHasNoErrors();

    $repayment = Repayment::sole();
    expect($repayment->account_id)->toBe($this->user->account_id);
    expect($repayment->person_id)->toBe($this->person->id);
    expect($repayment->amount_cents)->toBe(31340);
    expect($repayment->received_on->toDateString())->toBe('2027-06-15');

    $this->delete(route('repayments.destroy', $repayment))->assertSessionHasNoErrors();
    expect(Repayment::count())->toBe(0);
});

test('a repayment cannot pass what is still open', function () {
    Loan::factory()->create([...$this->mine, 'person_id' => $this->person->id, 'amount_cents' => 50000]);
    Repayment::factory()->create([...$this->mine, 'person_id' => $this->person->id, 'amount_cents' => 30000]);

    $this->actingAs($this->user)
        ->post(route('repayments.store'), [...$this->payload, 'amount' => '200,01'])
        ->assertSessionHasErrors(['amount' => "O valor passa do que a pessoa deve (R\$\u{a0}200,00)."]);

    $this->post(route('repayments.store'), [...$this->payload, 'amount' => '200,00'])->assertSessionHasNoErrors();

    $this->post(route('repayments.store'), [...$this->payload, 'amount' => '1,00'])
        ->assertSessionHasErrors(['amount' => 'Esta pessoa não deve nada.']);

    expect((int) Repayment::sum('amount_cents'))->toBe(50000);
});

test('repayment validation', function (array $override, string $field) {
    Loan::factory()->create([...$this->mine, 'person_id' => $this->person->id]);

    $this->actingAs($this->user)
        ->post(route('repayments.store'), [...$this->payload, ...$override])
        ->assertSessionHasErrors($field);

    expect(Repayment::count())->toBe(0);
})->with([
    'no person' => [['debtor_id' => null], 'debtor_id'],
    'zero' => [['amount' => '0'], 'amount'],
    'bad money' => [['amount' => '300.00'], 'amount'],
    'no date' => [['received_on' => null], 'received_on'],
]);

test('guests are sent to login', function () {
    $repayment = Repayment::factory()->create($this->mine);

    $this->post(route('repayments.store'), $this->payload)->assertRedirect(route('login'));
    $this->delete(route('repayments.destroy', $repayment))->assertRedirect(route('login'));

    expect(Repayment::withoutGlobalScopes()->count())->toBe(1);
});

test('another account\'s people, debts and repayments are out of reach', function () {
    $other = User::factory()->create();
    $foreignPerson = Person::factory()->create(['account_id' => $other->account_id]);
    Loan::factory()->create(['account_id' => $other->account_id, 'person_id' => $foreignPerson->id]);
    $foreign = Repayment::factory()->create(['account_id' => $other->account_id]);

    $this->actingAs($this->user);

    $this->post(route('repayments.store'), [...$this->payload, 'debtor_id' => $foreignPerson->id])->assertSessionHasErrors('debtor_id');
    $this->delete(route('repayments.destroy', $foreign))->assertNotFound();

    expect(Repayment::withoutGlobalScopes()->count())->toBe(1);
});

test('third parties never move my balances: their invoice share, loans and repayments stay out', function () {
    $this->travelTo('2027-06-20 10:00:00');
    $statement = CardStatement::factory()->create([...$this->mine, 'payment_month' => '2027-06-01', 'due_date' => '2027-06-10', 'paid_cents' => 62000, 'paid_on' => '2027-06-10']);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'reimbursed_by_id' => $this->person->id, 'amount_cents' => 50000]);
    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $statement->id, 'amount_cents' => 12000]);
    Loan::factory()->create([...$this->mine, 'person_id' => $this->person->id, 'amount_cents' => 100000, 'lent_on' => '2027-06-02']);
    Loan::factory()->create([...$this->mine, 'person_id' => $this->person->id, 'amount_cents' => 7000, 'lent_on' => '2027-05-31']);
    Repayment::factory()->create([...$this->mine, 'person_id' => $this->person->id, 'amount_cents' => 30000, 'received_on' => '2027-06-30']);
    Repayment::factory()->create([...$this->mine, 'person_id' => $this->person->id, 'amount_cents' => 4000, 'received_on' => '2027-07-01']);

    $this->actingAs($this->user)
        ->get(route('months.show', '2027-06'))
        ->assertInertia(fn ($page) => $page
            ->where('summary.receivedCents', 0)
            ->where('summary.paidCents', 12000)
            ->where('summary.expensesCents', 12000)
            ->where('statements.0.thirdParties.0.totalCents', 50000));
});
