<?php

declare(strict_types=1);

namespace App\Actions\V1\Account;

use App\Models\Account;
use Illuminate\Database\Eloquent\Collection;

final class ListAccountsAction
{
    public function handle(int $userId): Collection
    {
        return Account::query()
            ->with('currency')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();
    }
}
