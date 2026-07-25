<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('logs in with valid credentials and returns a token', function () {
    User::factory()->create([
        'email' => 'doc@clinic.test',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->postJson('/api/v1/login', [
        'email' => 'doc@clinic.test',
        'password' => 'secret123',
    ]);

    $response->assertSuccessful()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);
});

it('rejects invalid credentials', function () {
    User::factory()->create([
        'email' => 'doc@clinic.test',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->postJson('/api/v1/login', [
        'email' => 'doc@clinic.test',
        'password' => 'wrong',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrorFor('email');
});

it('blocks protected routes without a token', function () {
    $this->getJson('/api/v1/patients')->assertUnauthorized();
});

it('returns the authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/me')
        ->assertSuccessful()
        ->assertJsonPath('email', $user->email);
});
