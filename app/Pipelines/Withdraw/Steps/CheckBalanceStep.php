<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw\Steps;

use App\Exceptions\Domain\InsufficientBalanceException;
use App\Pipelines\Withdraw\WithdrawContext;
use Closure;

final class CheckBalanceStep
{
    public function handle(WithdrawContext $context, Closure $next): WithdrawContext
    {
        $balance = (float) $context->account->balance;

        if ($balance < $context->input->amount) {
            throw new InsufficientBalanceException();
        }

        return $next($context);
    }
}
