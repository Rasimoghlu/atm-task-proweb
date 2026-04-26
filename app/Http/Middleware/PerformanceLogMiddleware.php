<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class PerformanceLogMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);

        $response = $next($request);

        $durationMs = (hrtime(true) - $startedAt) / 1_000_000;

        Log::channel(config('logging.default'))->info('api.request.performance', [
            'method' => $request->method(),
            'uri' => $request->getRequestUri(),
            'status' => $response->getStatusCode(),
            'duration_ms' => round($durationMs, 2),
            'user_id' => optional($request->user())->id,
            'ip' => $request->ip(),
        ]);

        $response->headers->set('X-Response-Time-Ms', (string) round($durationMs, 2));

        return $response;
    }
}
