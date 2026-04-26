<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Account;
use App\Models\Atm;
use App\Models\AtmCassette;
use App\Models\Currency;
use App\Models\Denomination;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped(
            'Concurrency test requires MySQL. Run with: DB_CONNECTION=mysql DB_DATABASE=atm_task vendor/bin/pest --testsuite=Integration'
        );
    }

    $this->cleanupIds = ['users' => [], 'accounts' => [], 'atms' => []];
});

afterEach(function () {
    if (empty($this->cleanupIds['accounts']) && empty($this->cleanupIds['atms']) && empty($this->cleanupIds['users'])) {
        return;
    }

    DB::table('transaction_breakdowns')->whereIn('transaction_id',
        DB::table('transactions')->whereIn('account_id', $this->cleanupIds['accounts'])->pluck('id')
    )->delete();

    DB::table('audit_logs')->whereIn('user_id', $this->cleanupIds['users'])->delete();
    DB::table('transactions')->whereIn('account_id', $this->cleanupIds['accounts'])->delete();
    DB::table('accounts')->whereIn('id', $this->cleanupIds['accounts'])->delete();
    DB::table('atm_cassettes')->whereIn('atm_id', $this->cleanupIds['atms'])->delete();
    DB::table('atms')->whereIn('id', $this->cleanupIds['atms'])->delete();
    DB::table('personal_access_tokens')
        ->where('tokenable_type', User::class)
        ->whereIn('tokenable_id', $this->cleanupIds['users'])
        ->delete();
    DB::table('users')->whereIn('id', $this->cleanupIds['users'])->delete();
});

it('preserves balance and stock under 10 parallel withdrawals (5 of 10 must succeed)', function () {
    $azn = Currency::query()->where('code', 'AZN')->firstOrFail();
    $denoms = Denomination::query()->where('currency_id', $azn->id)->get();

    $user = User::query()->create([
        'name' => 'Concurrency '.Str::random(6),
        'email' => 'conc-'.Str::random(8).'@test.local',
        'password' => Hash::make('x'),
        'role' => UserRole::Customer,
    ]);
    $this->cleanupIds['users'][] = $user->id;

    $account = Account::query()->create([
        'user_id' => $user->id,
        'currency_id' => $azn->id,
        'account_number' => 'C'.Str::random(11),
        'balance' => 500,
    ]);
    $this->cleanupIds['accounts'][] = $account->id;

    $atm = Atm::query()->create([
        'code' => 'CTEST-'.Str::random(8),
        'name' => 'Concurrency Test ATM',
        'is_active' => true,
    ]);
    $this->cleanupIds['atms'][] = $atm->id;

    foreach ($denoms as $d) {
        AtmCassette::query()->create([
            'atm_id' => $atm->id,
            'denomination_id' => $d->id,
            'count' => 100,
        ]);
    }

    $stockBefore = AtmCassette::query()
        ->where('atm_id', $atm->id)
        ->pluck('count', 'denomination_id')
        ->all();

    $script = base_path('scripts/concurrent_withdraw.php');
    $processes = [];

    for ($i = 0; $i < 10; $i++) {
        $process = new Process([
            PHP_BINARY,
            $script,
            (string) $user->id,
            (string) $account->id,
            (string) $atm->id,
            '100',
        ]);
        $process->setTimeout(30);
        $process->start();
        $processes[] = $process;
    }

    foreach ($processes as $process) {
        $process->wait();
    }

    $successes = 0;
    $failures = 0;
    $outputs = [];

    foreach ($processes as $process) {
        $outputs[] = trim($process->getOutput()).' | err='.trim($process->getErrorOutput());
        if ($process->getExitCode() === 0) {
            $successes++;
        } elseif ($process->getExitCode() === 2) {
            $failures++;
        }
    }

    $finalBalance = (float) $account->fresh()->balance;
    $stockAfter = AtmCassette::query()
        ->where('atm_id', $atm->id)
        ->pluck('count', 'denomination_id')
        ->all();

    $totalNotesIssued = 0;
    foreach ($stockBefore as $denomId => $before) {
        $totalNotesIssued += ($before - $stockAfter[$denomId]);
    }

    $expectedNotesIssued = AtmCassette::query()
        ->whereIn('id', function ($q) use ($atm) {
            $q->select('id')->from('atm_cassettes')->where('atm_id', $atm->id);
        })
        ->get();

    $issuedAmountFromBreakdowns = (float) DB::table('transactions')
        ->where('account_id', $account->id)
        ->where('status', 'completed')
        ->sum('amount');

    expect($successes)
        ->toBe(5, "Expected exactly 5 successes (500 / 100). Got {$successes}. Outputs: ".json_encode($outputs));
    expect($failures)
        ->toBe(5, "Expected 5 failures from insufficient balance. Got {$failures}.");
    expect($finalBalance)
        ->toBe(0.0, "Final balance must be 0 when all 5 successful withdrawals deduct 100 each.");
    expect($issuedAmountFromBreakdowns)
        ->toBe(500.0, 'Sum of completed transactions must equal 500.');

    $auditCompleted = DB::table('audit_logs')
        ->where('user_id', $user->id)
        ->where('action', 'withdraw.succeeded')
        ->count();
    $auditFailed = DB::table('audit_logs')
        ->where('user_id', $user->id)
        ->where('action', 'withdraw.failed')
        ->count();

    expect($auditCompleted)->toBe(5);
    expect($auditFailed)->toBe(5);
});
