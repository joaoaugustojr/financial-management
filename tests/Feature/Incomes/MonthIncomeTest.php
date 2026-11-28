<?php

use App\Models\Income;
use App\Models\PaymentMonth;
use App\Models\RecurringIncome;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->month = PaymentMonth::factory()->create(['account_id' => $this->user->account_id]);
    $this->payload = ['name' => 'Serviço extra', 'expected' => '1.500,00', 'expected_on' => '2027-01-20'];
});

test('several one-off incomes are added to an opened month', function () {
    $this->actingAs($this->user)
        ->post(route('incomes.store', $this->month), $this->payload)
        ->assertSessionHasNoErrors();
    $this->post(route('incomes.store', $this->month), [...$this->payload, 'name' => 'Venda', 'expected_on' => null])
        ->assertSessionHasNoErrors();

    $income = Income::where('name', 'Serviço extra')->sole();
    expect($income->account_id)->toBe($this->user->account_id);
    expect($income->payment_month->toDateString())->toBe('2027-01-01');
    expect($income->expected_cents)->toBe(150000);
    expect($income->expected_on->toDateString())->toBe('2027-01-20');
    expect($income->recurring_income_id)->toBeNull();
    expect(Income::where('name', 'Venda')->sole()->expected_on)->toBeNull();
});

test('incomes go only into a month that was opened', function (string $month) {
    $this->actingAs($this->user)
        ->post("/months/{$month}/incomes", $this->payload)
        ->assertNotFound();

    expect(Income::count())->toBe(0);
})->with(['2027-02', '2027-13', '2027-1']);

test('income validation', function (array $override, string $field) {
    $this->actingAs($this->user)
        ->post(route('incomes.store', $this->month), [...$this->payload, ...$override])
        ->assertSessionHasErrors($field);
})->with([
    'no name' => [['name' => ''], 'name'],
    'zero' => [['expected' => '0'], 'expected'],
    'bad money' => [['expected' => '1500.00'], 'expected'],
    'bad date' => [['expected_on' => '20/01/2027'], 'expected_on'],
]);

test('an income is edited, received, set back to expected and deleted', function () {
    $income = Income::factory()->create(['account_id' => $this->user->account_id, 'recurring_income_id' => RecurringIncome::factory()->create(['account_id' => $this->user->account_id])->id]);

    $this->actingAs($this->user)
        ->patch(route('incomes.update', $income), [...$this->payload, 'expected' => '13.000'])
        ->assertSessionHasNoErrors();
    expect($income->refresh()->expected_cents)->toBe(1300000);

    $this->patch(route('incomes.received', $income), ['received' => '12.800,50', 'received_on' => '2027-01-06'])
        ->assertSessionHasNoErrors();
    $income->refresh();
    expect($income->received_cents)->toBe(1280050);
    expect($income->received_on->toDateString())->toBe('2027-01-06');

    $this->patch(route('incomes.received', $income), ['received' => null, 'received_on' => null])
        ->assertSessionHasNoErrors();
    $income->refresh();
    expect($income->received_cents)->toBeNull();
    expect($income->received_on)->toBeNull();

    $this->delete(route('incomes.destroy', $income))->assertSessionHasNoErrors();
    expect(Income::count())->toBe(0);
});

test('receiving needs both the amount and the date', function (array $payload, string $field) {
    $income = Income::factory()->create(['account_id' => $this->user->account_id]);

    $this->actingAs($this->user)
        ->patch(route('incomes.received', $income), $payload)
        ->assertSessionHasErrors($field);

    expect($income->refresh()->received_on)->toBeNull();
})->with([
    'amount without date' => [['received' => '100,00', 'received_on' => null], 'received_on'],
    'date without amount' => [['received' => null, 'received_on' => '2027-01-06'], 'received'],
    'bad money' => [['received' => '100.00', 'received_on' => '2027-01-06'], 'received'],
]);

test('guests are sent to login', function () {
    $income = Income::factory()->create(['account_id' => $this->user->account_id]);

    $this->post(route('incomes.store', $this->month), $this->payload)->assertRedirect(route('login'));
    $this->patch(route('incomes.received', $income), ['received' => '1,00', 'received_on' => '2027-01-06'])->assertRedirect(route('login'));

    expect(Income::withoutGlobalScopes()->count())->toBe(1);
});

test('another account\'s months and incomes are not found', function () {
    $other = User::factory()->create();
    $foreignMonth = PaymentMonth::factory()->create(['account_id' => $other->account_id, 'payment_month' => '2027-03-01']);
    $foreign = Income::factory()->create(['account_id' => $other->account_id]);

    $this->actingAs($this->user);

    $this->post(route('incomes.store', $foreignMonth), $this->payload)->assertNotFound();
    $this->patch(route('incomes.update', $foreign), $this->payload)->assertNotFound();
    $this->patch(route('incomes.received', $foreign), ['received' => '1,00', 'received_on' => '2027-01-06'])->assertNotFound();
    $this->delete(route('incomes.destroy', $foreign))->assertNotFound();

    expect(Income::withoutGlobalScopes()->whereKey($foreign->id)->value('received_on'))->toBeNull();
    expect(Income::withoutGlobalScopes()->count())->toBe(1);
});
