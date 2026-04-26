<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Transaction;

use App\Actions\V1\Transaction\ListTransactionsAction;
use App\DTO\V1\ListTransactionsDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\ListTransactionsRequest;
use App\Http\Resources\V1\TransactionResource;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final class ListTransactionsController extends Controller
{
    public function __invoke(ListTransactionsRequest $request, ListTransactionsAction $action): JsonResponse
    {
        $paginator = $action->handle(ListTransactionsDTO::fromRequest($request));

        $paginator->setCollection(
            $paginator->getCollection()->map(static fn ($t) => (new TransactionResource($t))->toArray($request))
        );

        return ApiResponse::success(data: $paginator);
    }
}
