<?php
use Prometheus\CollectorRegistry;
use Prometheus\Storage\APCng;

abstract class Router {
    /** @return void */
    abstract function handle_request(mixed $request);

    /** @var ?APCng */
    private $adapter;

    /** @var ?CollectorRegistry */
    private $registry;

    /** stores request metrics into APCu */
    function record_metrics(string $httpMethod, string $route, int $statusCode, float $requestStarted): void {
        if (function_exists('apcu_enabled') && apcu_enabled() && Config::get(Config::METRICS_ENABLED)) {
            try {
                $this->adapter ??= new APCng();
                $this->registry ??= new CollectorRegistry($this->adapter);

                $labels = [$httpMethod, get_class($this), $route, (string)$statusCode];

                $counter = $this->registry->getOrRegisterCounter(
                    '',
                    'http_requests_total',
                    'The total number of HTTP requests processed',
                    ['method', 'router', 'route', 'status']
                );

                $counter->inc($labels);

                $duration = microtime(true) - $requestStarted;

                $histogram = $this->registry->getOrRegisterHistogram(
                    '',
                    'http_request_duration_seconds',
                    'Application response times in seconds',
                    ['method', 'router', 'route', 'status'],
                    [0.1, 0.25, 0.5, 1.0, 3.0]
                );

                $histogram->observe($duration, $labels);

            } catch (\Throwable $e) {
                user_error("Router error ({$route}): " . $e->getMessage() .
                        " (" . get_class($e) . ") in " . $e->getFile() . ":" . $e->getLine(), E_USER_WARNING);
            }
        }
    }
}
