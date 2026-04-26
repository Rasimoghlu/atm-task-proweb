<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction\Filters;

use App\Actions\V1\Transaction\TransactionQuery;
use Closure;

final class AccountFilter
{
    public function handle(TransactionQuery $query, Closure $next): TransactionQuery
    {
        if ($query->dto->accountId !== null) {
            $query->builder->where('account_id', $query->dto->accountId);
        }

        return $next($query);
    }
}
