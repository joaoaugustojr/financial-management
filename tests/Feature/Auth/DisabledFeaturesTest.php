<?php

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
