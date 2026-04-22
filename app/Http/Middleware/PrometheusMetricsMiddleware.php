<?php

namespace App\Http\Middleware;

use App\Services\MetricsService;
use Closure;
use Illuminate\Http\Request;

class PrometheusMetricsMiddleware
{
    protected MetricsService $metrics;

    public function __construct(MetricsService $metrics)
    {
        $this->metrics = $metrics;
    }

    public function handle(Request $request, Closure $next)
    {
        $start = microtime(true);

        $response = $next($request);

        $duration = microtime(true) - $start;

        // Increment request counter
        $this->metrics->incrementHttpRequests(
            $request->method(),
            $request->route()?->uri() ?? 'unknown'
        );

        // Track latency
        $this->metrics->observeRequestDuration(
            $request->method(),
            $request->route()?->uri() ?? 'unknown',
            $duration
        );

        return $response;
    }
}
