<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Account;

use App\Actions\V1\Account\CreateAccountAction;
use App\DTO\V1\CreateAccountDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\CreateAccountRequest;
use App\Http\Resources\V1\AccountResource;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final class CreateAccountController extends Controller
{
    public function __invoke(CreateAccountRequest $request, CreateAccountAction $action): JsonResponse
    {
        $account = $action->handle(
            CreateAccountDTO::fromRequest($request),
            $request->ip(),
            $request->userAgent(),
        );

        return ApiResponse::success(
            data: new AccountResource($account),
            message: 'Account created.',
            status: 201,
        );
    }
}
