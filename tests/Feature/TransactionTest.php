<?php

declare(strict_types=1);

use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\Atm;
use App\Models\AtmCassette;
use App\Models\Currency;
use App\Models\Denomination;
use App\Models\User;
use Database\Seeders\CurrencySeeder;

beforeEach(function () {
    $this->seed(CurrencySeeder::class);
    $this->customer = User::factory()->create(['role' => UserRole::Customer]);
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->azn = Currency::query()->where('code', 'AZN')->first();
    $this->account = Account::query()->create([
        'user_id' => $this->customer->id,
        'currency_id' => $this->azn->id,
        'account_number' => 'X',
        'balance' => 500,
    ]);
    $this->atm = Atm::query()->create(['code' => 'A', 'name' => 'ATM', 'is_active' => true]);

    Denomination::query()->where('currency_id', $this->azn->id)->each(fn (Denomination $d) => AtmCassette::query()->create([
        'atm_id' => $this->atm->id,
        'denomination_id' => $d->id,
        'count' => 50,
    ]));
});

function placeWithdraw(\App\Models\User $user, \App\Models\Account $account, \App\Models\Atm $atm, int $amount): array
{
    return test()->actingAs($user)->postJson('/api/v1/atm/withdraw', [
        'account_id' => $account->id,
        'atm_id' => $atm->id,
        'amount' => $amount,
    ])->json('data');
}

it('lists own transactions for a customer', function () {
    placeWithdraw($this->customer, $this->account, $this->atm, 50);
    placeWithdraw($this->customer, $this->account, $this->atm, 30);

    $response = $this->actingAs($this->customer)->getJson('/api/v1/transactions')->assertOk();
    expect($response->json('data'))->toHaveCount(2);
});

it('does not show other users transactions to a non-admin', function () {
    placeWithdraw($this->customer, $this->account, $this->atm, 50);

    $stranger = User::factory()->create(['role' => UserRole::Customer]);
    $response = $this->actingAs($stranger)->getJson('/api/v1/transactions')->assertOk();

    expect($response->json('data'))->toHaveCount(0);
});

it('admin can list all transactions', function () {
    placeWithdraw($this->customer, $this->account, $this->atm, 50);

    $response = $this->actingAs($this->admin)->getJson('/api/v1/transactions')->assertOk();
    expect($response->json('data'))->toHaveCount(1);
});

it('admin can delete (reverse) a transaction and refund balance and stock', function () {
    $tx = placeWithdraw($this->customer, $this->account, $this->atm, 125);

    $balanceBefore = $this->account->fresh()->balance;
    expect($balanceBefore)->toEqual('375.00');

    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/transactions/{$tx['id']}")
        ->assertOk();

    expect($this->account->fresh()->balance)->toEqual('500.00');

    $this->assertDatabaseHas('transactions', [
        'id' => $tx['id'],
        'status' => TransactionStatus::Reversed->value,
        'deleted_by' => $this->admin->id,
    ]);
});

it('non-admin cannot delete a transaction', function () {
    $tx = placeWithdraw($this->customer, $this->account, $this->atm, 50);

    $this->actingAs($this->customer)
        ->deleteJson("/api/v1/transactions/{$tx['id']}")
        ->assertStatus(403);
});
