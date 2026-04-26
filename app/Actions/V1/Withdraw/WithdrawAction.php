<?php

declare(strict_types=1);

namespace App\Actions\V1\Withdraw;

use App\DTO\V1\WithdrawDTO;
use App\Enums\AuditAction;
use App\Events\AuditEvent;
use App\Exceptions\Domain\DomainException;
use App\Models\Transaction;
use App\Pipelines\Withdraw\Steps\CalculateBanknotesStep;
use App\Pipelines\Withdraw\Steps\CheckBalanceStep;
use App\Pipelines\Withdraw\Steps\CheckIdempotencyStep;
use App\Pipelines\Withdraw\Steps\DispatchAuditEventStep;
use App\Pipelines\Withdraw\Steps\LoadAccountStep;
use App\Pipelines\Withdraw\Steps\LoadAtmStep;
use App\Pipelines\Withdraw\Steps\PersistTransactionStep;
use App\Pipelines\Withdraw\Steps\ValidateAmountStep;
use App\Pipelines\Withdraw\WithdrawContext;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Facades\DB;

final class WithdrawAction
{
    private const array PIPES = [
        CheckIdempotencyStep::class,
        LoadAtmStep::class,
        LoadAccountStep::class,
        ValidateAmountStep::class,
        CheckBalanceStep::class,
        CalculateBanknotesStep::class,
        PersistTransactionStep::class,
        DispatchAuditEventStep::class,
    ];

    public function __construct(private readonly Pipeline $pipeline) {}

    public function handle(WithdrawDTO $dto): Transaction
    {
        $context = new WithdrawContext($dto);

        try {
            $result = DB::transaction(fn () => $this->pipeline
                ->send($context)
                ->through(self::PIPES)
                ->thenReturn());
        } catch (DomainException $e) {
            $this->auditFailure($dto, $e);
            throw $e;
        }

        return $result->isReplay() ? $result->replayedTransaction : $result->transaction;
    }

    private function auditFailure(WithdrawDTO $dto, DomainException $e): void
    {
        event(new AuditEvent(
            userId: $dto->userId,
            action: AuditAction::WithdrawFailed,
            newValues: [
                'error_code' => $e->errorCode(),
                'message' => $e->getMessage(),
                'amount' => $dto->amount,
                'account_id' => $dto->accountId,
                'atm_id' => $dto->atmId,
                'idempotency_key' => $dto->idempotencyKey,
            ],
            ipAddress: $dto->ipAddress,
            userAgent: $dto->userAgent,
        ));
    }
}
