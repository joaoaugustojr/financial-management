<?php

use App\Actions\Categories\CreateDefaultCategoriesAction;
use App\Models\Account;
use App\Models\Category;
use App\Models\Subcategory;
use App\Support\Tenancy\CurrentAccount;

test('a new account gets the generic category list', function () {
    $account = Account::factory()->create();

    app(CreateDefaultCategoriesAction::class)->handle($account);
    [$first, $categories, $subcategories] = app(CurrentAccount::class)->runAs($account->id, fn () => [
        Category::orderBy('position')->value('name'),
        Category::count(),
        Subcategory::count(),
    ]);

    expect($first)->toBe('Casa');
    expect($categories)->toBe(7);
    expect($subcategories)->toBeGreaterThan(10);
});
