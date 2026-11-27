<?php

use App\Models\Account;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

test('the seeder creates the initial user from config', function () {
    config(['app.initial_user' => [
        'name' => 'Owner',
        'email' => 'Owner@Example.com',
        'password' => 'secret-password',
    ]]);

    $this->seed(DatabaseSeeder::class);

    $user = User::sole();

    expect($user->email)->toBe('owner@example.com');
    expect($user->account->name)->toBe('Owner');
    expect(Hash::check('secret-password', $user->password))->toBeTrue();
});

test('running the seeder twice does not duplicate the user', function () {
    config(['app.initial_user' => [
        'name' => 'Owner',
        'email' => 'owner@example.com',
        'password' => 'secret-password',
    ]]);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(1);
    expect(Account::count())->toBe(1);
});

test('no user is created when the initial user is not configured', function () {
    config(['app.initial_user' => ['name' => null, 'email' => null, 'password' => null]]);

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0);
});
