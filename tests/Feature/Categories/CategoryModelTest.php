<?php

use App\Enums\CategoryIcon;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('categories and subcategories are isolated by account', function () {
    $mine = User::factory()->create();
    $other = User::factory()->create();

    $myCategory = Category::factory()->create(['account_id' => $mine->account_id]);
    Subcategory::factory()->for($myCategory)->create();
    Subcategory::factory()->create(['category_id' => Category::factory()->create(['account_id' => $other->account_id])->id]);

    $this->actingAs($mine);

    expect(Category::count())->toBe(1);
    expect(Subcategory::count())->toBe(1);
    expect(Category::first()->subcategories)->toHaveCount(1);
});

test('the same category name is allowed in different accounts but not twice in one', function () {
    $first = Category::factory()->create(['name' => 'Casa']);
    Category::factory()->create(['name' => 'Casa']);

    expect(fn () => Category::factory()->create(['name' => 'Casa', 'account_id' => $first->account_id]))
        ->toThrow(QueryException::class);
});

test('a subcategory cannot point at a category of another account', function () {
    $category = Category::factory()->create();
    $otherAccountCategory = Category::factory()->create();

    expect(fn () => Subcategory::factory()->create([
        'category_id' => $category->id,
        'account_id' => $otherAccountCategory->account_id,
    ]))->toThrow(QueryException::class);
});

test('a category with subcategories cannot be deleted', function () {
    $category = Category::factory()->create();
    Subcategory::factory()->for($category)->create();

    expect(fn () => Category::withoutGlobalScopes()->whereKey($category->id)->delete())
        ->toThrow(QueryException::class);
});

test('the database rejects an icon outside the curated list', function () {
    $category = Category::factory()->create(['icon' => CategoryIcon::House]);

    expect(fn () => DB::table('categories')->where('id', $category->id)->update(['icon' => 'skull']))
        ->toThrow(QueryException::class);
});
