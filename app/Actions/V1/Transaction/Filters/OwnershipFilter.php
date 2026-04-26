<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction\Filters;

use App\Actions\V1\Transaction\TransactionQuery;
use Closure;

final class OwnershipFilter
{
    public function handle(TransactionQuery $query, Closure $next): TransactionQuery
    {
        if (! $query->dto->isAdmin) {
            $query->builder->whereHas('account', static fn ($q) => $q->where('user_id', $query->dto->userId));
        }

        return $next($query);
    }
}
