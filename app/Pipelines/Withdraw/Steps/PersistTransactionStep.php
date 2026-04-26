<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw\Steps;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\Domain\IdempotencyConflictException;
use App\Models\AtmCassette;
use App\Models\Transaction;
use App\Models\TransactionBreakdown;
use App\Pipelines\Withdraw\WithdrawContext;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

final class PersistTransactionStep
{
    public function handle(WithdrawContext $context, Closure $next): WithdrawContext
    {
        $context->account->decrement('balance', $context->input->amount);

        foreach ($context->allocation as $allocation) {
            AtmCassette::query()
                ->where('atm_id', $context->atm->id)
                ->where('denomination_id', $allocation->denominationId)
                ->decrement('count', $allocation->count);
        }

        try {
            $transaction = Transaction::query()->create([
                'uuid' => (string) Str::uuid(),
                'account_id' => $context->account->id,
                'atm_id' => $context->atm->id,
                'currency_id' => $context->account->currency_id,
                'type' => TransactionType::Withdraw,
                'status' => TransactionStatus::Completed,
                'amount' => $context->input->amount,
                'idempotency_key' => $context->input->idempotencyKey,
                'created_by' => $context->input->userId,
            ]);
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                throw new IdempotencyConflictException();
            }
            throw $e;
        }

        $rows = array_map(
            static fn ($a) => [
                'transaction_id' => $transaction->id,
                'denomination_id' => $a->denominationId,
                'count' => $a->count,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            $context->allocation,
        );

        TransactionBreakdown::query()->insert($rows);

        $context->transaction = $transaction->load(['breakdowns.denomination', 'currency']);

        return $next($context);
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        return $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate');
    }
}
