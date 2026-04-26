<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction\Filters;

use App\Actions\V1\Transaction\TransactionQuery;
use Closure;

final class TypeFilter
{
    public function handle(TransactionQuery $query, Closure $next): TransactionQuery
    {
        if ($query->dto->type !== null) {
            $query->builder->where('type', $query->dto->type->value);
        }

        return $next($query);
    }
}
