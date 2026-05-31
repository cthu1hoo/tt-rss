<?php
    require_once "vendor/autoload.php";

    if (extension_loaded("opentelemetry") && getenv("OTEL_PHP_AUTOLOAD_ENABLED") === "true") {
        new OtelInstrumentation();
    }
