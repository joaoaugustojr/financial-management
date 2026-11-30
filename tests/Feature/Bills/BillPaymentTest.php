<?php

use App\Models\Bill;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->bill = Bill::factory()->create(['account_id' => $this->user->account_id]);
});

test('a bill is marked as paid with the real amount and date, and back to unpaid', function () {
    $this->actingAs($this->user)
        ->patch(route('bills.paid', $this->bill), ['amount' => '1.234,56', 'date' => '2027-01-09'])
        ->assertSessionHasNoErrors();
    $this->bill->refresh();
    expect($this->bill->paid_cents)->toBe(123456);
    expect($this->bill->paid_on->toDateString())->toBe('2027-01-09');

    $this->patch(route('bills.paid', $this->bill), ['amount' => null, 'date' => null])
        ->assertSessionHasNoErrors();
    $this->bill->refresh();
    expect($this->bill->paid_cents)->toBeNull();
    expect($this->bill->paid_on)->toBeNull();
});

test('paying needs both the amount and the date', function (array $payload, string $field) {
    $this->actingAs($this->user)
        ->patch(route('bills.paid', $this->bill), $payload)
        ->assertSessionHasErrors($field);

    expect($this->bill->refresh()->paid_on)->toBeNull();
})->with([
    'amount without date' => [['amount' => '100,00', 'date' => null], 'date'],
    'date without amount' => [['amount' => null, 'date' => '2027-01-09'], 'amount'],
    'bad money' => [['amount' => '100.00', 'date' => '2027-01-09'], 'amount'],
    'nothing sent' => [[], 'amount'],
    'bad date' => [['amount' => '100,00', 'date' => '09/01/2027'], 'date'],
]);

test('guests are sent to login', function () {
    $this->patch(route('bills.paid', $this->bill), ['amount' => '1,00', 'date' => '2027-01-09'])
        ->assertRedirect(route('login'));

    expect($this->bill->refresh()->paid_on)->toBeNull();
});

test('another account\'s bill is not found', function () {
    $foreign = Bill::factory()->create();

    $this->actingAs($this->user)
        ->patch(route('bills.paid', $foreign), ['amount' => '1,00', 'date' => '2027-01-09'])
        ->assertNotFound();

    expect($foreign->refresh()->paid_on)->toBeNull();
});
