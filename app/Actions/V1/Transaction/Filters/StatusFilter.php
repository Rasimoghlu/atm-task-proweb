<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction\Filters;

use App\Actions\V1\Transaction\TransactionQuery;
use Closure;

final class StatusFilter
{
    public function handle(TransactionQuery $query, Closure $next): TransactionQuery
    {
        if ($query->dto->status !== null) {
            $query->builder->where('status', $query->dto->status->value);
        }

        return $next($query);
    }
}
