<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction;

use App\Models\Transaction;

final class ShowTransactionAction
{
    public function handle(Transaction $transaction): Transaction
    {
        return $transaction->load(['breakdowns.denomination', 'currency', 'account']);
    }
}
