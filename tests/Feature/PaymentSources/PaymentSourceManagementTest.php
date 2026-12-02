<?php

use App\Enums\PaymentKind;
use App\Models\PaymentSource;
use App\Models\User;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->foreign = PaymentSource::factory()->create(['name' => 'Alheio']);
});

test('the page lists the account payment sources, cards first', function () {
    PaymentSource::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Boleto']);
    PaymentSource::factory()->creditCard()->create(['account_id' => $this->user->account_id, 'name' => 'Nubank']);

    $this->actingAs($this->user)
        ->get(route('payment-sources.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('payment-sources/Index')
            ->has('sources', 2)
            ->where('sources.0.name', 'Nubank')
            ->where('sources.0.closingDay', 3));
});

test('a credit card needs closing and due days', function () {
    $this->actingAs($this->user)
        ->post(route('payment-sources.store'), ['name' => 'Nubank', 'kind' => 'credit_card'])
        ->assertSessionHasErrors(['closing_day', 'due_day']);

    $this->post(route('payment-sources.store'), ['name' => 'Nubank', 'kind' => 'credit_card', 'closing_day' => 32, 'due_day' => 10])
        ->assertSessionHasErrors('closing_day');

    $this->post(route('payment-sources.store'), ['name' => 'Nubank', 'kind' => 'credit_card', 'closing_day' => '3', 'due_day' => '10'])
        ->assertSessionHasNoErrors();

    $card = PaymentSource::withoutGlobalScopes()->where('name', 'Nubank')->sole();
    expect($card->kind)->toBe(PaymentKind::CreditCard);
    expect([$card->closing_day, $card->due_day])->toBe([3, 10]);
});

test('days are dropped for non-card kinds', function () {
    $this->actingAs($this->user)
        ->post(route('payment-sources.store'), ['name' => 'Boleto', 'kind' => 'boleto', 'closing_day' => 3, 'due_day' => 10])
        ->assertSessionHasNoErrors();

    $boleto = PaymentSource::withoutGlobalScopes()->where('name', 'Boleto')->sole();
    expect($boleto->closing_day)->toBeNull();
});

test('a card chooses whether its invoice is imported, other kinds never are', function () {
    $this->actingAs($this->user)
        ->post(route('payment-sources.store'), ['name' => 'Porto', 'kind' => 'credit_card', 'closing_day' => 3, 'due_day' => 10, 'imports_statements' => false])
        ->assertSessionHasNoErrors();
    $this->post(route('payment-sources.store'), ['name' => 'Nubank', 'kind' => 'credit_card', 'closing_day' => 3, 'due_day' => 10, 'imports_statements' => true])
        ->assertSessionHasNoErrors();
    $this->post(route('payment-sources.store'), ['name' => 'Boleto', 'kind' => 'boleto', 'imports_statements' => true])
        ->assertSessionHasNoErrors();

    expect(PaymentSource::whereIn('name', ['Porto', 'Nubank', 'Boleto'])->orderBy('name')->pluck('imports_statements', 'name')->all())
        ->toBe(['Boleto' => false, 'Nubank' => true, 'Porto' => false]);
    expect(fn () => PaymentSource::factory()->create(['account_id' => $this->user->account_id, 'imports_statements' => true]))
        ->toThrow(QueryException::class);
});

test('the database rejects a card without days', function () {
    expect(fn () => PaymentSource::factory()->create(['kind' => PaymentKind::CreditCard]))
        ->toThrow(QueryException::class);
});

test('payment sources are edited, archived and restored, never across accounts', function () {
    $source = PaymentSource::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Pix']);

    $this->actingAs($this->user)
        ->patch(route('payment-sources.update', $source), ['name' => 'PIX', 'kind' => 'pix'])
        ->assertSessionHasNoErrors();
    $this->patch(route('payment-sources.archived', $source), ['archived' => true]);
    expect($source->refresh()->name)->toBe('PIX');
    expect($source->archived_at)->not->toBeNull();

    $this->patch(route('payment-sources.update', $this->foreign), ['name' => 'X', 'kind' => 'pix'])->assertNotFound();
    $this->post(route('payment-sources.store'), ['name' => 'PIX', 'kind' => 'pix'])->assertSessionHasErrors('name');
    $this->post(route('payment-sources.store'), ['name' => 'Alheio', 'kind' => 'pix'])->assertSessionHasNoErrors();
});

test('a new account starts with the common payment sources', function () {
    config(['app.initial_user' => ['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'secret-password']]);

    $this->seed();

    $owner = User::where('email', 'owner@example.com')->first();

    expect($owner)->not->toBeNull();
    expect(PaymentSource::withoutGlobalScopes()->where('account_id', $owner->account_id)->pluck('name')->all())
        ->toContain('Boleto', 'PIX', 'Débito automático', 'Dinheiro');
});
