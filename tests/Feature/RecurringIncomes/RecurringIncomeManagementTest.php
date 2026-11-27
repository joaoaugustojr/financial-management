<?php

use App\Models\RecurringIncome;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->payload = [
        'name' => 'Empresa A',
        'expected' => '12.000,00',
        'day_of_month' => 5,
        'starts_month' => '2027-01',
        'ends_month' => null,
    ];
});

test('a recurring income is created and listed', function () {
    $this->actingAs($this->user)
        ->post(route('recurring-incomes.store'), $this->payload)
        ->assertSessionHasNoErrors();

    $income = RecurringIncome::withoutGlobalScopes()->sole();
    expect($income->expected_cents)->toBe(1200000);
    expect($income->account_id)->toBe($this->user->account_id);

    $this->get(route('recurring-incomes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('recurring-incomes/Index')
            ->has('incomes', 1)
            ->where('incomes.0.expectedCents', 1200000));
});

test('recurring income validation', function (array $override, string $field) {
    $this->actingAs($this->user)
        ->post(route('recurring-incomes.store'), [...$this->payload, ...$override])
        ->assertSessionHasErrors($field);
})->with([
    'zero' => [['expected' => '0'], 'expected'],
    'bad money' => [['expected' => '12000.00'], 'expected'],
    'day 0' => [['day_of_month' => 0], 'day_of_month'],
    'end before start' => [['ends_month' => '2026-01'], 'ends_month'],
    'no name' => [['name' => ''], 'name'],
]);

test('incomes are updated, paused and deleted, never across accounts', function () {
    $income = RecurringIncome::factory()->create(['account_id' => $this->user->account_id]);
    $foreign = RecurringIncome::factory()->create();

    $this->actingAs($this->user)
        ->patch(route('recurring-incomes.update', $income), [...$this->payload, 'expected' => '13.500'])
        ->assertSessionHasNoErrors();
    expect($income->refresh()->expected_cents)->toBe(1350000);

    $this->patch(route('recurring-incomes.active', $income), ['active' => false]);
    expect($income->refresh()->is_active)->toBeFalse();

    $this->patch(route('recurring-incomes.update', $foreign), $this->payload)->assertNotFound();
    $this->delete(route('recurring-incomes.destroy', $foreign))->assertNotFound();

    $this->delete(route('recurring-incomes.destroy', $income));
    expect(RecurringIncome::find($income->id))->toBeNull();
});
