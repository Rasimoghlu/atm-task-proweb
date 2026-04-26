<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Withdraw;

use App\Actions\V1\Withdraw\WithdrawAction;
use App\DTO\V1\WithdrawDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\WithdrawRequest;
use App\Http\Resources\V1\TransactionResource;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final class WithdrawController extends Controller
{
    public function __invoke(WithdrawRequest $request, WithdrawAction $action): JsonResponse
    {
        $transaction = $action->handle(WithdrawDTO::fromRequest($request));

        return ApiResponse::success(
            data: new TransactionResource($transaction),
            message: 'Withdrawal completed.',
            status: 201,
        );
    }
}
