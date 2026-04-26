<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Transaction;

use App\Actions\V1\Transaction\DeleteTransactionAction;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteTransactionController extends Controller
{
    public function __invoke(Request $request, Transaction $transaction, DeleteTransactionAction $action): JsonResponse
    {
        $action->handle($request->user(), $transaction, $request->ip(), $request->userAgent());

        return ApiResponse::success(message: 'Transaction reversed and deleted.');
    }
}
