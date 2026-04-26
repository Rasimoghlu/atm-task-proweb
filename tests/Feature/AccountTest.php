<?php

declare(strict_types=1);

use App\Enums\CurrencyCode;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\Currency;
use App\Models\User;
use Database\Seeders\CurrencySeeder;

beforeEach(fn () => $this->seed(CurrencySeeder::class));

it('creates a new currency account for the authenticated user', function () {
    $user = User::factory()->create(['role' => UserRole::Customer]);

    $response = $this->actingAs($user)
        ->postJson('/api/v1/accounts', ['currency' => CurrencyCode::AZN->value, 'initial_balance' => 100])
        ->assertCreated()
        ->assertJsonPath('data.currency.code', 'AZN');

    expect((float) $response->json('data.balance'))->toEqual(100.0);
});

it('rejects duplicate account for the same currency', function () {
    $user = User::factory()->create(['role' => UserRole::Customer]);
    $azn = Currency::query()->where('code', 'AZN')->first();

    Account::query()->create([
        'user_id' => $user->id,
        'currency_id' => $azn->id,
        'account_number' => 'EXISTING1',
        'balance' => 0,
    ]);

    $this->actingAs($user)
        ->postJson('/api/v1/accounts', ['currency' => 'AZN'])
        ->assertStatus(422)
        ->assertJsonPath('errors.currency.0', 'Account for this currency already exists.');
});

it('lists only the authenticated user accounts', function () {
    $user = User::factory()->create(['role' => UserRole::Customer]);
    $other = User::factory()->create(['role' => UserRole::Customer]);
    $azn = Currency::query()->where('code', 'AZN')->first();

    Account::query()->create(['user_id' => $user->id, 'currency_id' => $azn->id, 'account_number' => 'A', 'balance' => 0]);
    Account::query()->create(['user_id' => $other->id, 'currency_id' => $azn->id, 'account_number' => 'B', 'balance' => 0]);

    $response = $this->actingAs($user)->getJson('/api/v1/accounts')->assertOk();
    expect($response->json('data'))->toHaveCount(1);
});
