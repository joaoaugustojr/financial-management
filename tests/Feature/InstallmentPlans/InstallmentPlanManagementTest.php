<?php

use App\Enums\InstallmentOrigin;
use App\Models\Category;
use App\Models\InstallmentPlan;
use App\Models\PaymentSource;
use App\Models\Person;
use App\Models\Subcategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $account = $this->user->account_id;

    $this->subcategory = Subcategory::factory()->for(Category::factory()->create(['account_id' => $account, 'name' => 'Transporte']))->create(['name' => 'Financiamento']);
    $this->source = PaymentSource::factory()->create(['account_id' => $account, 'name' => 'Boleto']);

    $this->payload = [
        'name' => 'Financiamento do carro',
        'subcategory_id' => $this->subcategory->id,
        'person_id' => null,
        'payment_source_id' => $this->source->id,
        'installment' => '950,00',
        'installments_count' => 48,
        'first_month' => '2026-11',
        'due_day' => 12,
    ];
});

test('a manual plan is created and shows its progress as of today', function () {
    $this->travelTo('2027-01-15');

    $this->actingAs($this->user)
        ->post(route('installment-plans.store'), $this->payload)
        ->assertSessionHasNoErrors();

    $plan = InstallmentPlan::withoutGlobalScopes()->sole();
    expect($plan->origin)->toBe(InstallmentOrigin::Manual);
    expect($plan->installment_cents)->toBe(95000);

    $this->get(route('installment-plans.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('installment-plans/Index')
            ->where('plans.0.dueCount', 3)
            ->where('plans.0.lastMonth', '2030-10-01')
            ->where('plans.0.origin', 'manual'));
});

test('installment plan validation', function (array $override, string $field) {
    $this->actingAs($this->user)
        ->post(route('installment-plans.store'), [...$this->payload, ...$override])
        ->assertSessionHasErrors($field);
})->with([
    'zero installment' => [['installment' => '0,00'], 'installment'],
    'bad money' => [['installment' => '950.00'], 'installment'],
    'no installments' => [['installments_count' => 0], 'installments_count'],
    'too many installments' => [['installments_count' => 601], 'installments_count'],
    'no due day' => [['due_day' => null], 'due_day'],
    'bad month' => [['first_month' => '11/2026'], 'first_month'],
]);

test('references from another account are rejected', function () {
    $foreignPerson = Person::factory()->create();
    $card = PaymentSource::factory()->creditCard()->create(['account_id' => $this->user->account_id]);

    $this->actingAs($this->user)
        ->post(route('installment-plans.store'), [...$this->payload, 'person_id' => $foreignPerson->id])
        ->assertSessionHasErrors('person_id');
    $this->post(route('installment-plans.store'), [...$this->payload, 'payment_source_id' => $card->id, 'reimbursed_by_id' => $foreignPerson->id])
        ->assertSessionHasErrors('reimbursed_by_id');
});

test('only a plan on a credit card is paid back by someone', function () {
    $mother = Person::factory()->create(['account_id' => $this->user->account_id]);
    $card = PaymentSource::factory()->creditCard()->create(['account_id' => $this->user->account_id]);

    $this->actingAs($this->user)
        ->post(route('installment-plans.store'), [...$this->payload, 'reimbursed_by_id' => $mother->id])
        ->assertSessionHasErrors(['reimbursed_by_id' => 'Só o que é pago no cartão de crédito pode ser reembolsado.']);

    $this->post(route('installment-plans.store'), [...$this->payload, 'payment_source_id' => $card->id, 'reimbursed_by_id' => $mother->id])
        ->assertSessionHasNoErrors();
    expect(InstallmentPlan::sole()->reimbursed_by_id)->toBe($mother->id);
});

test('manual plans are edited and deleted, never across accounts', function () {
    $plan = InstallmentPlan::factory()->create([
        'account_id' => $this->user->account_id,
        'subcategory_id' => $this->subcategory->id,
        'payment_source_id' => $this->source->id,
    ]);
    $foreign = InstallmentPlan::factory()->create();

    $this->actingAs($this->user)
        ->patch(route('installment-plans.update', $plan), [...$this->payload, 'installments_count' => 36])
        ->assertSessionHasNoErrors();
    expect($plan->refresh()->installments_count)->toBe(36);

    $this->patch(route('installment-plans.update', $foreign), $this->payload)->assertNotFound();
    $this->delete(route('installment-plans.destroy', $foreign))->assertNotFound();

    $this->delete(route('installment-plans.destroy', $plan));
    expect(InstallmentPlan::find($plan->id))->toBeNull();
});

test('card plans cannot be edited or deleted from the registry', function () {
    $plan = InstallmentPlan::factory()->card()->create([
        'account_id' => $this->user->account_id,
        'subcategory_id' => $this->subcategory->id,
        'payment_source_id' => $this->source->id,
    ]);

    $this->actingAs($this->user)
        ->patch(route('installment-plans.update', $plan), $this->payload)
        ->assertNotFound();
    $this->delete(route('installment-plans.destroy', $plan))->assertNotFound();
});
