<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw\Steps;

use App\Exceptions\Domain\AccountMismatchException;
use App\Models\Account;
use App\Pipelines\Withdraw\WithdrawContext;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class LoadAccountStep
{
    public function handle(WithdrawContext $context, Closure $next): WithdrawContext
    {
        $account = Account::query()
            ->with('currency')
            ->lockForUpdate()
            ->find($context->input->accountId);

        if ($account === null) {
            throw (new ModelNotFoundException())->setModel(Account::class);
        }

        if ($account->user_id !== $context->input->userId) {
            throw new AccountMismatchException();
        }

        $context->account = $account;

        return $next($context);
    }
}
