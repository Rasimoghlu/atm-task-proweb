<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if ($argc < 5) {
    fwrite(STDERR, "usage: concurrent_withdraw.php <user_id> <account_id> <atm_id> <amount>\n");
    exit(99);
}

$dto = new \App\DTO\V1\WithdrawDTO(
    userId: (int) $argv[1],
    accountId: (int) $argv[2],
    atmId: (int) $argv[3],
    amount: (float) $argv[4],
    idempotencyKey: null,
    ipAddress: '127.0.0.1',
    userAgent: 'concurrent-withdraw-script',
);

try {
    $tx = $app->make(\App\Actions\V1\Withdraw\WithdrawAction::class)->handle($dto);
    fwrite(STDOUT, "OK transaction_id={$tx->id} amount={$tx->amount}\n");
    exit(0);
} catch (\App\Exceptions\Domain\DomainException $e) {
    fwrite(STDOUT, "FAIL ".$e->errorCode().' '.$e->getMessage()."\n");
    exit(2);
} catch (\Throwable $e) {
    fwrite(STDERR, "ERR ".$e::class.' '.$e->getMessage()."\n");
    exit(3);
}
