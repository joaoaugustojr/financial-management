<?php

use App\Models\User;

test('guests visiting the home page are sent to the login page', function () {
    $this->get(route('home'))
        ->assertRedirect('/dashboard');

    $this->get('/dashboard')
        ->assertRedirect(route('login'));
});

test('public registration is not available', function () {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Someone',
        'email' => 'someone@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
});

test('email verification and passkey routes are not available', function () {
    $this->get('/email/verify')->assertNotFound();
    $this->get('/passkeys/login/options')->assertNotFound();
});

test('the account cannot be deleted and appearance has no page of its own', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->delete('/settings/profile', ['password' => 'password'])->assertStatus(405);
    $this->get('/settings/appearance')->assertNotFound();

    expect($user->fresh())->not->toBeNull();
});
