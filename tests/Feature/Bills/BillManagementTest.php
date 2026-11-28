<?php

use App\Models\Bill;
use App\Models\Category;
use App\Models\PaymentMonth;
use App\Models\PaymentSource;
use App\Models\Subcategory;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->month = PaymentMonth::factory()->create(['account_id' => $this->user->account_id]);
    $category = Category::factory()->create(['account_id' => $this->user->account_id]);
    $this->payload = [
        'name' => 'Conserto',
        'subcategory_id' => Subcategory::factory()->create(['category_id' => $category->id])->id,
        'person_id' => null,
        'payment_source_id' => PaymentSource::factory()->create(['account_id' => $this->user->account_id])->id,
        'expected' => '350,00',
        'due_date' => '2027-01-18',
        'boleto_line' => '23790.12345 60000.000000 00000.000000 1 00000000035000',
    ];
});

test('a one-off bill is added to an opened month, keeping only the boleto digits', function () {
    $this->actingAs($this->user)
        ->post(route('bills.store', $this->month), $this->payload)
        ->assertSessionHasNoErrors();

    $bill = Bill::sole();
    expect($bill->account_id)->toBe($this->user->account_id);
    expect($bill->payment_month->toDateString())->toBe('2027-01-01');
    expect($bill->expected_cents)->toBe(35000);
    expect($bill->due_date->toDateString())->toBe('2027-01-18');
    expect($bill->boleto_line)->toBe('23790123456000000000000000000000100000000035000');
    expect($bill->recurring_bill_id)->toBeNull();
});

test('bill validation', function (array $override, string $field) {
    $this->actingAs($this->user)
        ->post(route('bills.store', $this->month), [...$this->payload, ...$override])
        ->assertSessionHasErrors($field);

    expect(Bill::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'bad money' => [['expected' => '350.00'], 'expected'],
    'no due date' => [['due_date' => ''], 'due_date'],
    'bad due date' => [['due_date' => '18/01/2027'], 'due_date'],
    'short boleto' => [['boleto_line' => '1234 5678'], 'boleto_line'],
    'no subcategory' => [['subcategory_id' => ''], 'subcategory_id'],
]);

test('a blank boleto line is stored as none', function () {
    $this->actingAs($this->user)
        ->post(route('bills.store', $this->month), [...$this->payload, 'boleto_line' => ' '])
        ->assertSessionHasNoErrors();

    expect(Bill::sole()->boleto_line)->toBeNull();
});

test('a bill is edited and deleted', function () {
    $bill = Bill::factory()->create(['account_id' => $this->user->account_id]);

    $this->actingAs($this->user)
        ->patch(route('bills.update', $bill), [...$this->payload, 'expected' => '400,00'])
        ->assertSessionHasNoErrors();
    expect($bill->refresh()->expected_cents)->toBe(40000);
    expect($bill->name)->toBe('Conserto');

    $this->delete(route('bills.destroy', $bill))->assertSessionHasNoErrors();
    expect(Bill::count())->toBe(0);
});

test('bills go only into a month opened by the account', function () {
    $foreignMonth = PaymentMonth::factory()->create(['payment_month' => '2027-02-01']);

    $this->actingAs($this->user);
    $this->post(route('bills.store', $foreignMonth), $this->payload)->assertNotFound();
    $this->post('/months/2027-05/bills', $this->payload)->assertNotFound();

    expect(Bill::withoutGlobalScopes()->count())->toBe(0);
});

test('another account\'s references are rejected', function (string $field) {
    $foreign = [
        'subcategory_id' => fn () => Subcategory::factory()->create(['category_id' => Category::factory()->create()->id])->id,
        'payment_source_id' => fn () => PaymentSource::factory()->create()->id,
    ][$field]();

    $this->actingAs($this->user)
        ->post(route('bills.store', $this->month), [...$this->payload, $field => $foreign])
        ->assertSessionHasErrors($field);
})->with(['subcategory_id', 'payment_source_id']);

test('another account\'s bill is not found', function () {
    $foreign = Bill::factory()->create();

    $this->actingAs($this->user);
    $this->patch(route('bills.update', $foreign), $this->payload)->assertNotFound();
    $this->delete(route('bills.destroy', $foreign))->assertNotFound();

    expect(Bill::withoutGlobalScopes()->whereKey($foreign->id)->exists())->toBeTrue();
});
