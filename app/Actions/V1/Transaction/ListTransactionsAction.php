<?php

declare(strict_types=1);

namespace App\Actions\V1\Transaction;

use App\DTO\V1\ListTransactionsDTO;
use App\Models\Transaction;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pipeline\Pipeline;

final class ListTransactionsAction
{
    private const FILTERS = [
        Filters\AccountFilter::class,
        Filters\OwnershipFilter::class,
        Filters\TypeFilter::class,
        Filters\StatusFilter::class,
        Filters\DateRangeFilter::class,
    ];

    public function __construct(private readonly Pipeline $pipeline) {}

    public function handle(ListTransactionsDTO $dto): LengthAwarePaginator
    {
        $query = Transaction::query()->with(['breakdowns.denomination', 'currency']);

        $query = $this->pipeline
            ->send(new TransactionQuery($query, $dto))
            ->through(self::FILTERS)
            ->thenReturn()
            ->builder;

        return $query->orderByDesc('id')->paginate($dto->perPage);
    }
}
