<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\V1\Auth\RegisterAction;
use App\DTO\V1\RegisterDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\RegisterRequest;
use App\Http\Resources\V1\UserResource;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, RegisterAction $action): JsonResponse
    {
        $result = $action->handle(
            RegisterDTO::fromRequest($request),
            $request->ip(),
            $request->userAgent(),
        );

        return ApiResponse::success(
            data: [
                'user' => (new UserResource($result['user']))->toArray($request),
                'token' => $result['token'],
            ],
            message: 'Registration successful.',
            status: 201,
        );
    }
}
