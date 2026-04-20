<?php

namespace App\Http\Middleware;

use App\Models\RequestLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordApiRequestMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $requestedAt = now();

        try {
            $response = $next($request);
        } catch (Throwable $throwable) {
            // Failed requests are still valuable for bottleneck analysis.
            $this->persistLog($request, 500, $startedAt, $requestedAt);

            throw $throwable;
        }

        $this->persistLog($request, $response->getStatusCode(), $startedAt, $requestedAt);

        return $response;
    }

    private function persistLog(Request $request, int $status, float $startedAt, $requestedAt): void
    {
        RequestLog::query()->create([
            'user_id' => $request->user()?->id,
            'method' => $request->method(),
            'path' => $request->path(),
            'route_name' => $request->route()?->getName(),
            'ip_address' => $request->ip(),
            'response_status' => $status,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'requested_at' => $requestedAt,
            'user_agent' => $request->userAgent(),
        ]);
    }
}
