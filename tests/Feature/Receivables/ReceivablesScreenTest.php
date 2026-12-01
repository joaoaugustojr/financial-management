<?php

use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\InstallmentPlan;
use App\Models\Loan;
use App\Models\PaymentSource;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Repayment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2027-06-20 10:00:00');
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
    $this->card = PaymentSource::factory()->creditCard()->create([...$this->mine, 'name' => 'Nubank']);
    $this->statements = collect(['2027-04', '2027-05', '2027-06'])->mapWithKeys(fn (string $month) => [$month => CardStatement::factory()->create([
        ...$this->mine,
        'payment_source_id' => $this->card->id,
        'payment_month' => "{$month}-01",
        'due_date' => "{$month}-10",
    ])]);
    $this->charge = fn (string $month, Person $person, int $cents, array $extra = []) => CardTransaction::factory()->create([
        ...$this->mine,
        'card_statement_id' => $this->statements[$month]->id,
        'reimbursed_by_id' => $person->id,
        'amount_cents' => $cents,
        ...$extra,
    ]);
});

/**
 * @return array<string, mixed>
 */
function receivablesProps(User $user): array
{
    return test()->actingAs($user)->get(route('receivables.index'))->assertOk()->viewData('page')['props'];
}

test('installments, card months and loans are paid off oldest first', function () {
    $a = Person::factory()->create([...$this->mine, 'name' => 'Pessoa A']);
    $b = Person::factory()->create([...$this->mine, 'name' => 'Pessoa B']);
    $c = Person::factory()->create([...$this->mine, 'name' => 'Pessoa C']);

    $repair = InstallmentPlan::factory()->card()->create([...$this->mine, 'name' => 'Conserto do carro', 'installments_count' => 10, 'first_month' => '2026-07-01', 'installment_cents' => 51340]);
    ($this->charge)('2027-04', $a, 51340, ['installment_number' => 9, 'installments_count' => 10, 'installment_plan_id' => $repair->id]);
    ($this->charge)('2027-05', $a, 51340, ['installment_number' => 10, 'installments_count' => 10, 'installment_plan_id' => $repair->id]);
    $glasses = InstallmentPlan::factory()->card()->create([...$this->mine, 'name' => 'Óculos', 'installments_count' => 3, 'first_month' => '2027-06-01', 'installment_cents' => 18000]);
    ($this->charge)('2027-06', $a, 18000, ['installment_number' => 1, 'installments_count' => 3, 'installment_plan_id' => $glasses->id]);
    Repayment::factory()->create([...$this->mine, 'person_id' => $a->id, 'amount_cents' => 51340 + 30000, 'received_on' => '2027-06-10']);

    ($this->charge)('2027-05', $b, 5000);
    ($this->charge)('2027-05', $b, 3890);
    ($this->charge)('2027-06', $b, 4660, ['description' => 'Farmácia']);
    Repayment::factory()->create([...$this->mine, 'person_id' => $b->id, 'amount_cents' => 8890, 'received_on' => '2027-05-20']);

    Loan::factory()->create([...$this->mine, 'person_id' => $c->id, 'description' => 'Empréstimo', 'amount_cents' => 100000, 'lent_on' => '2027-03-10', 'due_on' => '2027-05-30']);
    Repayment::factory()->create([...$this->mine, 'person_id' => $c->id, 'amount_cents' => 40000, 'received_on' => '2027-04-02']);

    CardTransaction::factory()->create([...$this->mine, 'card_statement_id' => $this->statements['2027-06']->id, 'amount_cents' => 99999]);

    $this->actingAs($this->user)
        ->get(route('receivables.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('receivables/Index')
            ->has('people')
            ->where('summary', [
                'month' => '2027-06-01',
                'openCents' => (51340 - 30000 + 18000) + 4660 + 60000,
                'debtorsCount' => 3,
                'overdueCents' => 60000,
                'receivedThisMonthCents' => 81340,
                'repaymentsThisMonthCount' => 1,
                'onCardsThisMonthCents' => 18000 + 4660,
            ])
            ->where('repayments.0.personName', 'Pessoa A'));

    $debtors = collect(receivablesProps($this->user)['debtors'])->keyBy('name');
    $lines = fn (string $name) => collect($debtors[$name]['items'])->map(fn (array $item) => [$item['name'], $item['installment'], $item['month'], $item['amountCents'], $item['receivedCents'], $item['status']])->all();

    expect($debtors->keys()->all())->toBe(['Pessoa A', 'Pessoa B', 'Pessoa C']);
    expect($debtors['Pessoa A']['openCents'])->toBe(21340 + 18000);
    expect($debtors['Pessoa A']['receivedCents'])->toBe(81340);
    expect($lines('Pessoa A'))->toBe([
        ['Conserto do carro', '9/10', '2027-04-01', 51340, 51340, 'received'],
        ['Conserto do carro', '10/10', '2027-05-01', 51340, 30000, 'partial'],
        ['Óculos', '1/3', '2027-06-01', 18000, 0, 'pending'],
        ['Óculos', '2/3', '2027-07-01', 18000, 0, 'expected'],
        ['Óculos', '3/3', '2027-08-01', 18000, 0, 'expected'],
    ]);
    expect(collect($debtors['Pessoa A']['items'])->pluck('openCents')->all())->toBe([0, 21340, 18000, 0, 0]);
    expect($lines('Pessoa B'))->toBe([
        [null, null, '2027-05-01', 8890, 8890, 'received'],
        ['Farmácia', null, '2027-06-01', 4660, 0, 'pending'],
    ]);
    expect($debtors['Pessoa B']['items'][0]['transactionsCount'])->toBe(2);
    expect($lines('Pessoa C'))->toBe([['Empréstimo', null, null, 100000, 40000, 'overdue']]);
    expect($debtors['Pessoa C']['items'][0]['loan']['dueOn'])->toBe('2027-05-30');
});

test('registry charges paid back by someone are owed in opened months without that invoice, expected later', function () {
    $mother = Person::factory()->create([...$this->mine, 'name' => 'Mãe']);
    $pj = PaymentSource::factory()->creditCard()->create([...$this->mine, 'name' => 'Nubank PJ']);

    InstallmentPlan::factory()->create([...$this->mine, 'name' => 'Conserto do carro', 'payment_source_id' => $pj->id, 'installment_cents' => 51342, 'installments_count' => 6, 'first_month' => '2027-02-01', 'reimbursed_by_id' => $mother->id]);
    InstallmentPlan::factory()->create([...$this->mine, 'name' => 'Já na fatura', 'payment_source_id' => $this->card->id, 'installment_cents' => 1000, 'installments_count' => 2, 'first_month' => '2027-06-01', 'reimbursed_by_id' => $mother->id]);
    RecurringBill::factory()->create([...$this->mine, 'name' => 'Celular', 'payment_source_id' => $pj->id, 'expected_cents' => 5000, 'starts_month' => '2027-01-01', 'reimbursed_by_id' => $mother->id]);
    RecurringBill::factory()->create([...$this->mine, 'name' => 'Pausada', 'payment_source_id' => $pj->id, 'starts_month' => '2027-01-01', 'is_active' => false, 'reimbursed_by_id' => $mother->id]);
    InstallmentPlan::factory()->create([...$this->mine, 'name' => 'Meu', 'payment_source_id' => $pj->id, 'first_month' => '2027-04-01']);
    Repayment::factory()->create([...$this->mine, 'person_id' => $mother->id, 'amount_cents' => 51342, 'received_on' => '2027-05-10']);

    $debtors = receivablesProps($this->user)['debtors'];

    expect($debtors)->toHaveCount(1);
    expect($debtors[0]['openCents'])->toBe(5000 + (51342 + 5000) * 2);
    expect(collect($debtors[0]['items'])->map(fn (array $item) => [$item['name'], $item['installment'], $item['month'], $item['cardName'], $item['status']])->all())->toBe([
        ['Celular', null, '2027-04-01', 'Nubank PJ', 'received'],
        ['Conserto do carro', '3/6', '2027-04-01', 'Nubank PJ', 'partial'],
        ['Celular', null, '2027-05-01', 'Nubank PJ', 'pending'],
        ['Conserto do carro', '4/6', '2027-05-01', 'Nubank PJ', 'pending'],
        ['Celular', null, '2027-06-01', 'Nubank PJ', 'pending'],
        ['Conserto do carro', '5/6', '2027-06-01', 'Nubank PJ', 'pending'],
        ['Conserto do carro', '6/6', '2027-07-01', 'Nubank PJ', 'expected'],
        ['Já na fatura', '2/2', '2027-07-01', 'Nubank', 'expected'],
    ]);
});

test('the screen asks for login', function () {
    $this->get(route('receivables.index'))->assertRedirect(route('login'));
});

test('another account\'s debts, loans and repayments stay out', function () {
    $other = User::factory()->create();
    $foreign = Person::factory()->create(['account_id' => $other->account_id]);
    Loan::factory()->create(['account_id' => $other->account_id, 'person_id' => $foreign->id]);
    Repayment::factory()->create(['account_id' => $other->account_id, 'person_id' => $foreign->id]);

    $props = receivablesProps($this->user);

    expect($props['debtors'])->toBe([]);
    expect($props['repayments'])->toBe([]);
    expect($props['summary']['openCents'])->toBe(0);
});
