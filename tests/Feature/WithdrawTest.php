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
    $this->user = User::factory()->create(['role' => UserRole::Customer]);
    $this->azn = Currency::query()->where('code', 'AZN')->first();
    $this->account = Account::query()->create([
        'user_id' => $this->user->id,
        'currency_id' => $this->azn->id,
        'account_number' => 'TESTACCT',
        'balance' => 1000,
    ]);
    $this->atm = Atm::query()->create([
        'code' => 'ATM-T',
        'name' => 'Test ATM',
        'is_active' => true,
    ]);

    Denomination::query()->where('currency_id', $this->azn->id)->each(function (Denomination $d) {
        AtmCassette::query()->create([
            'atm_id' => $this->atm->id,
            'denomination_id' => $d->id,
            'count' => 50,
        ]);
    });
});

it('withdraws 125 AZN as 100×1, 20×1, 5×1 (PDF example)', function () {
    $response = $this->actingAs($this->user)->postJson('/api/v1/atm/withdraw', [
        'account_id' => $this->account->id,
        'atm_id' => $this->atm->id,
        'amount' => 125,
    ])->assertCreated();

    $breakdown = collect($response->json('data.breakdowns'))
        ->mapWithKeys(fn ($b) => [$b['denomination'] => $b['count']])
        ->all();

    expect($breakdown)->toBe([100 => 1, 20 => 1, 5 => 1]);
    expect($this->account->fresh()->balance)->toEqual('875.00');
});

it('rejects withdrawal exceeding the account balance', function () {
    $this->actingAs($this->user)->postJson('/api/v1/atm/withdraw', [
        'account_id' => $this->account->id,
        'atm_id' => $this->atm->id,
        'amount' => 5000,
    ])->assertStatus(422)->assertJsonPath('code', 'INSUFFICIENT_BALANCE');
});

it('rejects an account belonging to another user', function () {
    $other = User::factory()->create(['role' => UserRole::Customer]);

    $this->actingAs($other)->postJson('/api/v1/atm/withdraw', [
        'account_id' => $this->account->id,
        'atm_id' => $this->atm->id,
        'amount' => 50,
    ])->assertStatus(403)->assertJsonPath('code', 'ACCOUNT_MISMATCH');
});

it('rejects withdrawal when ATM cannot dispense the amount', function () {
    AtmCassette::query()->where('atm_id', $this->atm->id)->update(['count' => 0]);

    AtmCassette::query()
        ->where('atm_id', $this->atm->id)
        ->whereHas('denomination', fn ($q) => $q->where('value', 20))
        ->update(['count' => 1]);

    AtmCassette::query()
        ->where('atm_id', $this->atm->id)
        ->whereHas('denomination', fn ($q) => $q->where('value', 5))
        ->update(['count' => 1]);

    $this->actingAs($this->user)->postJson('/api/v1/atm/withdraw', [
        'account_id' => $this->account->id,
        'atm_id' => $this->atm->id,
        'amount' => 30,
    ])->assertStatus(422)->assertJsonPath('code', 'ATM_CANNOT_DISPENSE');
});

it('rejects amounts that are not multiples of the smallest denomination', function () {
    $this->actingAs($this->user)->postJson('/api/v1/atm/withdraw', [
        'account_id' => $this->account->id,
        'atm_id' => $this->atm->id,
        'amount' => 27,
    ])->assertStatus(422)->assertJsonPath('code', 'INVALID_AMOUNT');
});

it('replays the same transaction for a repeated idempotency key', function () {
    $first = $this->actingAs($this->user)
        ->withHeader('Idempotency-Key', 'abc-123')
        ->postJson('/api/v1/atm/withdraw', [
            'account_id' => $this->account->id,
            'atm_id' => $this->atm->id,
            'amount' => 100,
        ])->assertCreated()->json('data.uuid');

    $second = $this->actingAs($this->user)
        ->withHeader('Idempotency-Key', 'abc-123')
        ->postJson('/api/v1/atm/withdraw', [
            'account_id' => $this->account->id,
            'atm_id' => $this->atm->id,
            'amount' => 100,
        ])->assertCreated()->json('data.uuid');

    expect($second)->toBe($first);
    expect($this->account->fresh()->balance)->toEqual('900.00');
});

it('records a withdraw.failed audit log when balance is insufficient', function () {
    $this->actingAs($this->user)->postJson('/api/v1/atm/withdraw', [
        'account_id' => $this->account->id,
        'atm_id' => $this->atm->id,
        'amount' => 5000,
    ])->assertStatus(422);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->user->id,
        'action' => \App\Enums\AuditAction::WithdrawFailed->value,
    ]);
});

it('records a completed transaction with audit trail', function () {
    $this->actingAs($this->user)->postJson('/api/v1/atm/withdraw', [
        'account_id' => $this->account->id,
        'atm_id' => $this->atm->id,
        'amount' => 50,
    ])->assertCreated();

    $this->assertDatabaseHas('transactions', [
        'account_id' => $this->account->id,
        'amount' => 50,
        'status' => TransactionStatus::Completed->value,
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->user->id,
        'action' => \App\Enums\AuditAction::WithdrawSucceeded->value,
    ]);
});
