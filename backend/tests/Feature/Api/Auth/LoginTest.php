<?php

use App\Models\User;

test('a user logs in with the right credentials and gets a token', function () {
    $user = User::factory()->create(['email' => 'sanne@example.com']);

    $response = $this->postJson(route('v1.auth.login'), [
        'email'    => 'sanne@example.com',
        'password' => 'password',
    ]);

    $response->assertSuccessful()
        ->assertJsonStructure(['data' => ['token']]);

    expect($user->tokens()->count())->toBe(1);
});

test('the token gives access to the protected endpoints', function () {
    User::factory()->create(['email' => 'sanne@example.com']);

    $token = $this->postJson(route('v1.auth.login'), [
        'email'    => 'sanne@example.com',
        'password' => 'password',
    ])->json('data.token');

    $this->withToken($token)
        ->getJson(route('v1.devices.index'))
        ->assertSuccessful();
});

test('the email address is not case sensitive', function () {
    User::factory()->create(['email' => 'sanne@example.com']);

    $this->postJson(route('v1.auth.login'), [
        'email'    => 'Sanne@Example.com',
        'password' => 'password',
    ])->assertSuccessful();
});

test('a wrong password is a validation error on email', function () {
    User::factory()->create(['email' => 'sanne@example.com']);

    $this->postJson(route('v1.auth.login'), [
        'email'    => 'sanne@example.com',
        'password' => 'wrong',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('email and password are required', function () {
    $this->postJson(route('v1.auth.login'), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email', 'password']);
});
