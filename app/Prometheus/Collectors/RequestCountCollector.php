<?php

namespace App\Prometheus\Collectors;

use Spatie\Prometheus\Collectors\Collector;
use Prometheus\CollectorRegistry;

class TestCollector implements Collector
{
    public function register(): void
    {
        // Get the registry
        $registry = app(CollectorRegistry::class);

        // Test metric — guaranteed to show
        $registry->getOrRegisterGauge('app', 'test_metric', 'A test metric')->set(42);
    }
}
