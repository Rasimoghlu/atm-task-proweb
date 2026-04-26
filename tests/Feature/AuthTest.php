<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => $this->seed(CurrencySeeder::class));

it('registers a new user and returns a token', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'password' => 'secret-pw-1',
        'password_confirmation' => 'secret-pw-1',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', 'alice@example.com')
        ->assertJsonPath('data.user.role', UserRole::Customer->value);

    expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
});

it('rejects login with invalid credentials', function () {
    User::factory()->create([
        'email' => 'bob@example.com',
        'password' => Hash::make('right-password'),
        'role' => UserRole::Customer,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'bob@example.com',
        'password' => 'wrong',
    ])->assertStatus(401)
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('logs in and out successfully', function () {
    $user = User::factory()->create([
        'email' => 'carol@example.com',
        'password' => Hash::make('correct-pw'),
        'role' => UserRole::Customer,
    ]);

    $token = $this->postJson('/api/v1/auth/login', [
        'email' => 'carol@example.com',
        'password' => 'correct-pw',
    ])->json('data.token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/auth/logout')
        ->assertOk();
});

it('blocks unauthenticated requests to protected endpoints', function () {
    $this->getJson('/api/v1/accounts')->assertStatus(401);
});
