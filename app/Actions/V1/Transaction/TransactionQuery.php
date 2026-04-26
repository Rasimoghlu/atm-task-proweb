<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction;

use App\DTO\V1\ListTransactionsDTO;
use Illuminate\Database\Eloquent\Builder;

final class TransactionQuery
{
    public function __construct(
        public Builder $builder,
        public readonly ListTransactionsDTO $dto,
    ) {}
}
