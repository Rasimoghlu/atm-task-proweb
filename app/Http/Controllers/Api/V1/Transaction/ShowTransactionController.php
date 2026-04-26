<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Transaction;

use App\Actions\V1\Transaction\ShowTransactionAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\TransactionResource;
use App\Models\Transaction;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final class ShowTransactionController extends Controller
{
    public function __invoke(Transaction $transaction, ShowTransactionAction $action): JsonResponse
    {
        return ApiResponse::success(data: new TransactionResource($action->handle($transaction)));
    }
}
