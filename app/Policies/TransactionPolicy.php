<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

final class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin() || $transaction->account->user_id === $user->id;
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin();
    }
}
