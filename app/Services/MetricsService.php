<?php

namespace App\Services;


use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\InMemory as File;


class MetricsService
{
    protected CollectorRegistry $registry;
    protected string $storagePath;

    public function __construct()
    {
        // Path to store metrics files
        $this->storagePath = storage_path('metrics');

        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }

        $adapter = new File($this->storagePath);
        $this->registry = new CollectorRegistry($adapter);
    }

    // Increment HTTP request counter
    public function incrementHttpRequests(string $method, string $route): void
    {
        $counter = $this->registry->getOrRegisterCounter(
            'app',
            'http_requests_total',
            'Total HTTP Requests',
            ['method', 'route']
        );
        $counter->inc([$method, $route]);
    }

    // Track request duration
    public function observeRequestDuration(string $method, string $route, float $duration): void
    {
        $histogram = $this->registry->getOrRegisterHistogram(
            'app',
            'http_request_duration_seconds',
            'Request duration in seconds',
            ['method', 'route'],
            [0.1, 0.5, 1, 2, 5] // buckets
        );
        $histogram->observe($duration, [$method, $route]);
    }

    // Server metrics
    public function updateServerMetrics(): void
    {
        // Memory usage
        $memoryGauge = $this->registry->getOrRegisterGauge(
            'server',
            'memory_usage_bytes',
            'Memory used by PHP process'
        );
        $memoryGauge->set(memory_get_usage());

        // Peak memory
        $peakMemoryGauge = $this->registry->getOrRegisterGauge(
            'server',
            'memory_peak_bytes',
            'Peak memory used by PHP process'
        );
        $peakMemoryGauge->set(memory_get_peak_usage());

        // Disk free space
        $diskGauge = $this->registry->getOrRegisterGauge(
            'server',
            'disk_free_bytes',
            'Free disk space in bytes'
        );
        $diskGauge->set(disk_free_space(base_path()));

        // PHP process uptime
        $uptimeGauge = $this->registry->getOrRegisterGauge(
            'server',
            'php_process_uptime_seconds',
            'Time since PHP process started'
        );
        if (!defined('LARAVEL_START')) {
            define('LARAVEL_START', microtime(true));
        }
        $uptimeGauge->set(microtime(true) - LARAVEL_START);
    }

    // Return metrics in Prometheus format
    public function getMetrics(): string
    {
        $this->updateServerMetrics();
        $renderer = new RenderTextFormat();
        return $renderer->render($this->registry->getMetricFamilySamples());
    }
}
