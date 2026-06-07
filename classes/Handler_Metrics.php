<?php
use Prometheus\CollectorRegistry;
use Prometheus\Storage\APCng;
use Prometheus\RenderTextFormat;

#[\CsrfIgnored]
class Handler_Metrics extends Handler {
    /**
     * exports FPM Prometheus metrics stored in APCu
     * */
    public function metrics(): void {
        if (function_exists('apcu_enabled') && apcu_enabled() && Config::get(Config::METRICS_ENABLED)) {
            $metricsToken = $this->request->getString('token');

            if (!Config::get(Config::METRICS_SECRET_TOKEN) || $metricsToken === Config::get(Config::METRICS_SECRET_TOKEN)) {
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
