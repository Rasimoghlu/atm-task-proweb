<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw\Steps;

use App\Enums\AuditAction;
use App\Events\AuditEvent;
use App\Pipelines\Withdraw\WithdrawContext;
use Closure;

final class DispatchAuditEventStep
{
    public function handle(WithdrawContext $context, Closure $next): WithdrawContext
    {
        if ($context->isReplay()) {
            return $next($context);
        }

        event(new AuditEvent(
            userId: $context->input->userId,
            action: AuditAction::WithdrawSucceeded,
            auditableType: $context->transaction::class,
            auditableId: (int) $context->transaction->id,
            newValues: [
                'amount' => (float) $context->transaction->amount,
                'currency' => $context->account->currency->code->value,
                'breakdown' => array_map(
                    static fn ($a) => ['value' => $a->value, 'count' => $a->count],
                    $context->allocation,
                ),
                'atm_id' => $context->atm->id,
                'idempotency_key' => $context->input->idempotencyKey,
            ],
            ipAddress: $context->input->ipAddress,
            userAgent: $context->input->userAgent,
        ));

        return $next($context);
    }
}
