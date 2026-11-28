<?php

use App\Models\Person;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->person = Person::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Pessoa A']);
    $this->foreign = Person::factory()->create(['name' => 'Alheia']);
});

test('the page lists only the account people', function () {
    Person::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Antiga', 'archived_at' => now()]);

    $this->actingAs($this->user)
        ->get(route('people.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('people/Index')
            ->has('people', 1)
            ->where('people.0.name', 'Pessoa A'));
});

test('people are listed in the order they were added', function () {
    Person::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Ana']);
    Person::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Zé']);
    Person::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Bruno']);

    $this->actingAs($this->user)
        ->get(route('people.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('people.0.name', 'Pessoa A')
            ->where('people.1.name', 'Ana')
            ->where('people.2.name', 'Zé')
            ->where('people.3.name', 'Bruno'));
});

test('people are created, renamed, archived and restored', function () {
    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Pessoa B'])
        ->assertSessionHasNoErrors();

    $this->patch(route('people.update', $this->person), ['name' => 'Pessoa Z'])->assertSessionHasNoErrors();
    $this->patch(route('people.archived', $this->person), ['archived' => true]);

    expect($this->person->refresh()->name)->toBe('Pessoa Z');
    expect($this->person->archived_at)->not->toBeNull();

    $this->patch(route('people.archived', $this->person), ['archived' => false]);
    expect($this->person->refresh()->archived_at)->toBeNull();
    expect(Person::withoutGlobalScopes()->where('account_id', $this->user->account_id)->count())->toBe(2);
});

test('person names are unique per account', function () {
    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Pessoa A'])
        ->assertSessionHasErrors('name');

    $this->post(route('people.store'), ['name' => 'Alheia'])->assertSessionHasNoErrors();
    $this->post(route('people.store'), ['name' => ''])->assertSessionHasErrors('name');
});

test('another account person cannot be touched', function () {
    $this->actingAs($this->user);

    $this->patch(route('people.update', $this->foreign), ['name' => 'X'])->assertNotFound();
    $this->patch(route('people.archived', $this->foreign), ['archived' => true])->assertNotFound();
});
