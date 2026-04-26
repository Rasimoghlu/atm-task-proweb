<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw\Steps;

use App\Exceptions\Domain\InvalidAmountException;
use App\Pipelines\Withdraw\WithdrawContext;
use Closure;

final class ValidateAmountStep
{
    public function handle(WithdrawContext $context, Closure $next): WithdrawContext
    {
        $amount = $context->input->amount;

        if ($amount <= 0 || floor($amount) !== $amount) {
            throw new InvalidAmountException('Amount must be a positive integer.');
        }

        $smallest = $context->account->currency->code->smallestDenomination();

        if (((int) $amount) % $smallest !== 0) {
            throw new InvalidAmountException(
                "Amount must be a multiple of {$smallest} {$context->account->currency->code->value}."
            );
        }

        return $next($context);
    }
}
