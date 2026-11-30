<?php

use App\Enums\CategoryIcon;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->category = Category::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Casa', 'position' => 0]);
    $this->foreign = Category::factory()->create(['name' => 'Alheia']);
});

test('guests are sent to the login page', function () {
    $this->get(route('categories.index'))->assertRedirect(route('login'));
});

test('the page lists only the account categories, in order, without archived ones', function () {
    Subcategory::factory()->for($this->category)->create(['name' => 'Energia']);
    Category::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Velha', 'archived_at' => now()]);

    $this->actingAs($this->user)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('categories/Index')
            ->has('categories', 1)
            ->where('categories.0.name', 'Casa')
            ->where('categories.0.subcategories.0.name', 'Energia'));
});

test('archived categories show up when asked for', function () {
    Category::factory()->create(['account_id' => $this->user->account_id, 'name' => 'Velha', 'archived_at' => now()]);

    $this->actingAs($this->user)
        ->get(route('categories.index', ['archived' => 1]))
        ->assertInertia(fn (Assert $page) => $page->has('categories', 2)->where('showArchived', true));
});

test('a category is created at the end of the list', function () {
    $this->actingAs($this->user)
        ->post(route('categories.store'), ['name' => 'Pets', 'icon' => 'paw-print'])
        ->assertSessionHasNoErrors();

    $created = Category::withoutGlobalScopes()->where('name', 'Pets')->sole();

    expect($created->account_id)->toBe($this->user->account_id);
    expect($created->position)->toBe(1);
    expect($created->icon)->toBe(CategoryIcon::Paw);
});

test('the database accepts every icon of the enum', function (CategoryIcon $icon) {
    Category::factory()->create(['account_id' => $this->user->account_id, 'icon' => $icon]);
})->with(CategoryIcon::cases())->throwsNoExceptions();

test('category validation', function (array $payload, string $field) {
    $this->actingAs($this->user)
        ->post(route('categories.store'), $payload)
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['name' => '', 'icon' => 'house'], 'name'],
    'too long' => [['name' => str_repeat('a', 61), 'icon' => 'house'], 'name'],
    'duplicate in account' => [['name' => 'Casa', 'icon' => 'house'], 'name'],
    'unknown icon' => [['name' => 'Nova', 'icon' => 'skull'], 'icon'],
]);

test('a name used by another account is allowed', function () {
    $this->actingAs($this->user)
        ->post(route('categories.store'), ['name' => 'Alheia', 'icon' => 'house'])
        ->assertSessionHasNoErrors();
});

test('a category can be renamed and keep its own name', function () {
    $this->actingAs($this->user)
        ->patch(route('categories.update', $this->category), ['name' => 'Casa', 'icon' => 'car'])
        ->assertSessionHasNoErrors();

    expect($this->category->refresh()->icon)->toBe(CategoryIcon::Car);
});

test('a category can be archived and restored', function () {
    $this->actingAs($this->user)->patch(route('categories.archived', $this->category), ['archived' => true]);
    expect($this->category->refresh()->archived_at)->not->toBeNull();

    $this->actingAs($this->user)->patch(route('categories.archived', $this->category), ['archived' => false]);
    expect($this->category->refresh()->archived_at)->toBeNull();
});

test('categories can be reordered', function () {
    $second = Category::factory()->create(['account_id' => $this->user->account_id, 'position' => 1]);

    $this->actingAs($this->user)
        ->put(route('categories.reorder'), ['ids' => [$second->id, $this->category->id]])
        ->assertSessionHasNoErrors();

    expect($second->refresh()->position)->toBe(0);
    expect($this->category->refresh()->position)->toBe(1);
});

test('another account category cannot be touched', function () {
    $this->actingAs($this->user);

    $this->patch(route('categories.update', $this->foreign), ['name' => 'X', 'icon' => 'house'])->assertNotFound();
    $this->patch(route('categories.archived', $this->foreign), ['archived' => true])->assertNotFound();
    $this->post(route('subcategories.store', $this->foreign), ['name' => 'X'])->assertNotFound();
    $this->put(route('categories.reorder'), ['ids' => [$this->foreign->id, $this->category->id]])->assertSessionHasErrors('ids');

    expect($this->foreign->refresh()->name)->toBe('Alheia');
});

test('subcategories are created, renamed, archived and reordered inside their category', function () {
    $this->actingAs($this->user)
        ->post(route('subcategories.store', $this->category), ['name' => 'Energia'])
        ->assertSessionHasNoErrors();
    $this->post(route('subcategories.store', $this->category), ['name' => 'Água']);

    [$energy, $water] = $this->category->subcategories()->orderBy('position')->get();

    $this->patch(route('subcategories.update', $energy), ['name' => 'Luz'])->assertSessionHasNoErrors();
    $this->patch(route('subcategories.archived', $water), ['archived' => true]);
    $this->put(route('subcategories.reorder', $this->category), ['ids' => [$water->id, $energy->id]])->assertSessionHasNoErrors();

    expect($energy->refresh()->name)->toBe('Luz');
    expect($energy->position)->toBe(1);
    expect($water->refresh()->archived_at)->not->toBeNull();
});

test('a subcategory name is unique inside its category only', function () {
    $other = Category::factory()->create(['account_id' => $this->user->account_id]);
    Subcategory::factory()->for($this->category)->create(['name' => 'Energia']);

    $this->actingAs($this->user)
        ->post(route('subcategories.store', $this->category), ['name' => 'Energia'])
        ->assertSessionHasErrors('name');

    $this->post(route('subcategories.store', $other), ['name' => 'Energia'])->assertSessionHasNoErrors();
});

test('subcategories of another category cannot be mixed into a reorder', function () {
    $other = Category::factory()->create(['account_id' => $this->user->account_id]);
    $mine = Subcategory::factory()->for($this->category)->create();
    $elsewhere = Subcategory::factory()->for($other)->create();

    $this->actingAs($this->user)
        ->put(route('subcategories.reorder', $this->category), ['ids' => [$elsewhere->id, $mine->id]])
        ->assertSessionHasErrors('ids');
});
