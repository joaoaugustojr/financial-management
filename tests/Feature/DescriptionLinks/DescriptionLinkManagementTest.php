<?php

use App\Models\CardTransaction;
use App\Models\Category;
use App\Models\DescriptionLink;
use App\Models\Person;
use App\Models\Subcategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mine = ['account_id' => $this->user->account_id];
    $category = Category::factory()->create($this->mine);
    $this->groceries = Subcategory::factory()->create(['category_id' => $category->id]);
    $this->pharmacy = Subcategory::factory()->create(['category_id' => $category->id]);
    $this->friend = Person::factory()->create($this->mine);
    $this->link = DescriptionLink::factory()->create([...$this->mine, 'description' => 'loja exemplo', 'subcategory_id' => $this->groceries->id]);
});

test('the page lists the account links in description order', function () {
    DescriptionLink::factory()->create([...$this->mine, 'description' => 'farmacia exemplo']);
    DescriptionLink::factory()->create(['description' => 'alheia']);

    $this->actingAs($this->user)
        ->get(route('description-links.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('description-links/Index')
            ->where('links', fn ($links) => collect($links)->pluck('description')->all() === ['farmacia exemplo', 'loja exemplo'])
            ->has('categories')
            ->has('people'));
});

test('a link is corrected for the next imports without touching imported transactions', function () {
    $transaction = CardTransaction::factory()->create([...$this->mine, 'description' => 'Loja Exemplo', 'subcategory_id' => $this->groceries->id, 'is_from_link' => true]);

    $this->actingAs($this->user)
        ->patch(route('description-links.update', $this->link), [
            'subcategory_id' => $this->pharmacy->id,
            'person_id' => null,
            'reimbursed_by_id' => $this->friend->id,
        ])
        ->assertSessionHasNoErrors();

    expect($this->link->refresh())
        ->subcategory_id->toBe($this->pharmacy->id)
        ->reimbursed_by_id->toBe($this->friend->id);
    expect($transaction->refresh()->subcategory_id)->toBe($this->groceries->id);
});

test('a link is removed, so the next import leaves that description uncategorized', function () {
    $this->actingAs($this->user)
        ->delete(route('description-links.destroy', $this->link))
        ->assertSessionHasNoErrors();

    expect(DescriptionLink::count())->toBe(0);
});

test('link validation', function (Closure $override, string $field) {
    $this->actingAs($this->user)
        ->patch(route('description-links.update', $this->link), [
            'subcategory_id' => $this->pharmacy->id,
            'person_id' => null,
            'reimbursed_by_id' => null,
            ...$override(),
        ])
        ->assertSessionHasErrors($field);

    expect($this->link->refresh()->subcategory_id)->toBe($this->groceries->id);
})->with([
    'no subcategory' => [fn () => ['subcategory_id' => null], 'subcategory_id'],
    'another account\'s subcategory' => [fn () => ['subcategory_id' => Subcategory::factory()->create()->id], 'subcategory_id'],
    'another account\'s person' => [fn () => ['person_id' => Person::factory()->create()->id], 'person_id'],
    'another account\'s reimbursed by' => [fn () => ['reimbursed_by_id' => Person::factory()->create()->id], 'reimbursed_by_id'],
]);

test('another account\'s link is not found', function () {
    $foreign = DescriptionLink::factory()->create();

    $this->actingAs($this->user)
        ->patch(route('description-links.update', $foreign), ['subcategory_id' => $this->groceries->id])
        ->assertNotFound();
    $this->delete(route('description-links.destroy', $foreign))->assertNotFound();

    expect($foreign->fresh())->not->toBeNull();
});

test('guests are sent to login', function () {
    $this->get(route('description-links.index'))->assertRedirect(route('login'));
    $this->delete(route('description-links.destroy', $this->link))->assertRedirect(route('login'));
});
