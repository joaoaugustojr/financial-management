<?php

use App\Actions\Categories\CreateDefaultCategoriesAction;
use App\Models\Account;
use App\Models\Category;
use App\Models\Subcategory;
use App\Support\Tenancy\CurrentAccount;

test('a new account gets the generic category list', function () {
    $account = Account::factory()->create();

    app(CreateDefaultCategoriesAction::class)->handle($account);
    app(CurrentAccount::class)->set($account->id);

    expect(Category::orderBy('position')->pluck('name')->first())->toBe('Casa');
    expect(Category::count())->toBe(7);
    expect(Subcategory::where('account_id', $account->id)->count())->toBeGreaterThan(10);
});
