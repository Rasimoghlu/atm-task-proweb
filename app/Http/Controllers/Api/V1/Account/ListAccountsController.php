<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Account;

use App\Actions\V1\Account\ListAccountsAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AccountResource;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListAccountsController extends Controller
{
    public function __invoke(Request $request, ListAccountsAction $action): JsonResponse
    {
        $accounts = $action->handle((int) $request->user()->id);

        return ApiResponse::success(
            data: AccountResource::collection($accounts),
        );
    }
}
