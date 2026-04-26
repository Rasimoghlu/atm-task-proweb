<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction;

use App\Enums\AuditAction;
use App\Enums\TransactionStatus;
use App\Events\AuditEvent;
use App\Models\AtmCassette;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteTransactionAction
{
    public function handle(User $admin, Transaction $transaction, ?string $ip = null, ?string $userAgent = null): void
    {
        DB::transaction(function () use ($admin, $transaction, $ip, $userAgent): void {
            $original = [
                'status' => $transaction->status->value,
                'amount' => (float) $transaction->amount,
                'account_id' => $transaction->account_id,
                'atm_id' => $transaction->atm_id,
            ];

            if ($transaction->status === TransactionStatus::Completed) {
                $transaction->account()->lockForUpdate()->first()
                    ?->increment('balance', $transaction->amount);

                if ($transaction->atm_id !== null) {
                    foreach ($transaction->breakdowns as $breakdown) {
                        AtmCassette::query()
                            ->where('atm_id', $transaction->atm_id)
                            ->where('denomination_id', $breakdown->denomination_id)
                            ->increment('count', $breakdown->count);
                    }
                }
            }

            $transaction->status = TransactionStatus::Reversed;
            $transaction->deleted_by = $admin->id;
            $transaction->save();
            $transaction->delete();

            event(new AuditEvent(
                userId: $admin->id,
                action: AuditAction::TransactionDeleted,
                auditableType: $transaction::class,
                auditableId: $transaction->id,
                oldValues: $original,
                newValues: ['status' => TransactionStatus::Reversed->value, 'deleted_by' => $admin->id],
                ipAddress: $ip,
                userAgent: $userAgent,
            ));
        });
    }
}
