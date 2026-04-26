<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\V1\Auth\LoginAction;
use App\DTO\V1\LoginDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\LoginRequest;
use App\Http\Resources\V1\UserResource;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final class LoginController extends Controller
{
    public function __invoke(LoginRequest $request, LoginAction $action): JsonResponse
    {
        $result = $action->handle(
            LoginDTO::fromRequest($request),
            $request->ip(),
            $request->userAgent(),
        );

        return ApiResponse::success(
            data: [
                'user' => (new UserResource($result['user']))->toArray($request),
                'token' => $result['token'],
            ],
            message: 'Login successful.',
        );
    }
}
