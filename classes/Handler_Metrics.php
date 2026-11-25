<?php
use Prometheus\CollectorRegistry;
use Prometheus\Storage\APCng;
use Prometheus\RenderTextFormat;

#[\CsrfIgnored]
class Handler_Metrics extends Handler {
    /** decides whether a metrics request may see the exported metrics.
     *
     * An unset/empty METRICS_SECRET_TOKEN keeps the endpoint public (documented
     * behaviour in docs/Metrics.md); when a token is configured it has to match in
     * constant time.
     * */
    static function is_authorized(string $token, bool|int|string $secret): bool {
        if ($secret === "" || $secret === false)
            return true;

        return $token !== "" && hash_equals((string)$secret, $token);
    }

    /**
     * exports FPM Prometheus metrics stored in APCu
     * */
    public function metrics(): void {
        if (function_exists('apcu_enabled') && apcu_enabled() && Config::get(Config::METRICS_ENABLED)) {
            $metricsToken = $this->request->getString('token');

            if (self::is_authorized($metricsToken, Config::get(Config::METRICS_SECRET_TOKEN))) {
                $adapter = new APCng();
                $registry = new CollectorRegistry($adapter);

                $renderer = new RenderTextFormat();

                $metrics = $renderer->render($registry->getMetricFamilySamples());

                Response::text($metrics)->send();
            } else {
                Response::json(Errors::to_array(Errors::E_FORBIDDEN), 0, Errors::http_status(Errors::E_FORBIDDEN))->send();
            }
        } else {
            Response::json(Errors::to_array(Errors::E_UNKNOWN_METHOD), 0, Errors::http_status(Errors::E_UNKNOWN_METHOD))->send();
        }
    }
}
