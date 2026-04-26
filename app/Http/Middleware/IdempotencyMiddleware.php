<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\Domain\IdempotencyConflictException;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

final class IdempotencyMiddleware
{
    private const TTL_SECONDS = 86_400;
    private const LOCK_TTL_SECONDS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if ($key === null || $key === '') {
            return $next($request);
        }

        $userId = optional($request->user())->id ?? 'guest';
        $cacheKey = "idem:{$userId}:{$key}";
        $lockKey = "{$cacheKey}:lock";

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return new JsonResponse($cached['body'], $cached['status'], $cached['headers']);
        }

        $lock = Cache::lock($lockKey, self::LOCK_TTL_SECONDS);

        if (! $lock->get()) {
            throw new IdempotencyConflictException();
        }

        try {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return new JsonResponse($cached['body'], $cached['status'], $cached['headers']);
            }

            $response = $next($request);

            if ($response->getStatusCode() < 500) {
                Cache::put($cacheKey, [
                    'body' => json_decode((string) $response->getContent(), true),
                    'status' => $response->getStatusCode(),
                    'headers' => ['Idempotent-Replay' => 'false'],
                ], self::TTL_SECONDS);
            }

            return $response;
        } finally {
            $lock->release();
        }
    }
}
