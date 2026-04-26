<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction\Filters;

use App\Actions\V1\Transaction\TransactionQuery;
use Closure;

final class DateRangeFilter
{
    public function handle(TransactionQuery $query, Closure $next): TransactionQuery
    {
        if ($query->dto->from !== null) {
            $query->builder->where('created_at', '>=', $query->dto->from);
        }

        if ($query->dto->to !== null) {
            $query->builder->where('created_at', '<=', $query->dto->to);
        }

        return $next($query);
    }
}
