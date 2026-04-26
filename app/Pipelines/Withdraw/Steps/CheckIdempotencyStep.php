<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw\Steps;

use App\Models\Transaction;
use App\Pipelines\Withdraw\WithdrawContext;
use Closure;

final class CheckIdempotencyStep
{
    public function handle(WithdrawContext $context, Closure $next): WithdrawContext
    {
        $key = $context->input->idempotencyKey;

        if ($key !== null && $key !== '') {
            $existing = Transaction::query()
                ->where('idempotency_key', $key)
                ->where('created_by', $context->input->userId)
                ->first();

            if ($existing !== null) {
                $context->replayedTransaction = $existing->load(['breakdowns.denomination', 'currency']);

                return $context;
            }
        }

        return $next($context);
    }
}
