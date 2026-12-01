<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/tienda');

    expect(Hash::check('password', User::firstOrFail()->password))->toBeTrue();
});

test('registration requests are rate limited', function () {
    foreach (range(1, 6) as $attempt) {
        $this->post('/register', [])->assertSessionHasErrors();
    }

    $this->post('/register', [])->assertStatus(429);
});
