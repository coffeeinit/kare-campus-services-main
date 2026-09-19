<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\InMemory;

class PrometheusMetrics
{
    private CollectorRegistry $registry;

    public function __construct()
    {
        $this->registry = new CollectorRegistry(new InMemory());
        $this->registerDefaultMetrics();
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->path() === 'metrics') {
            return $this->renderMetrics();
        }

        $response = $next($request);

        // Record HTTP metrics
        $this->recordHttpMetrics($request, $response);

        return $response;
    }

    private function registerDefaultMetrics(): void
    {
        // HTTP Request Duration
        $this->registry->registerGauge('bookingapp', 'http_request_duration_seconds', 'HTTP request duration in seconds', ['method', 'route', 'status']);

        // HTTP Request Total
        $this->registry->registerCounter('bookingapp', 'http_requests_total', 'Total HTTP requests', ['method', 'route', 'status']);

        // Octane Workers
        $this->registry->registerGauge('bookingapp', 'octane_workers_active', 'Active Octane workers');

        // Queue Jobs
        $this->registry->registerCounter('bookingapp', 'queue_jobs_total', 'Total queue jobs processed', ['queue', 'job', 'status']);

        // Database Queries
        $this->registry->registerHistogram('bookingapp', 'db_query_duration_seconds', 'Database query duration', ['connection', 'query_type']);

        // Cache Operations
        $this->registry->registerCounter('bookingapp', 'cache_operations_total', 'Total cache operations', ['operation', 'result']);

        // Business Metrics
        $this->registry->registerGauge('bookingapp', 'active_students', 'Currently active students');
        $this->registry->registerGauge('bookingapp', 'active_allocations', 'Active hostel allocations');
        $this->registry->registerGauge('bookingapp', 'active_transport_bookings', 'Active transport bookings');
        $this->registry->registerGauge('bookingapp', 'pending_payments', 'Pending payment intents');
    }

    private function recordHttpMetrics(Request $request, Response $response): void
    {
        $method = $request->method();
        $route = $request->route()?->uri() ?? 'unknown';
        $status = (string) $response->getStatusCode();

        $counter = $this->registry->getCounter('bookingapp', 'http_requests_total');
        $counter->incBy(1, [$method, $route, $status]);
    }

    private function renderMetrics(): Response
    {
        $renderer = new RenderTextFormat();
        $output = $renderer->render($this->registry->getMetricFamilySamples());

        return new Response($output, 200, [
            'Content-Type' => RenderTextFormat::MIME_TYPE,
        ]);
    }

    public function getRegistry(): CollectorRegistry
    {
        return $this->registry;
    }
}