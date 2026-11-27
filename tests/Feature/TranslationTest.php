<?php

use App\Models\User;

test('validation messages are in portuguese', function () {
    $this->post(route('login.store'), ['email' => '', 'password' => ''])
        ->assertSessionHasErrors(['email' => 'O campo e-mail é obrigatório.']);
});

test('failed login message is in portuguese', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
});
