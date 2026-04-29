<?php
	use OpenTelemetry\API\Instrumentation\CachedInstrumentation;
	use OpenTelemetry\API\Trace\Span;
	use OpenTelemetry\API\Trace\StatusCode;
	use OpenTelemetry\Context\Context;
	use OpenTelemetry\SemConv\TraceAttributes;
	use OpenTelemetry\API\Globals;
	use OpenTelemetry\API\Trace\SpanKind;

	use function OpenTelemetry\Instrumentation\hook;

	require_once "vendor/autoload.php";

	if (extension_loaded("opentelemetry") && getenv("OTEL_PHP_AUTOLOAD_ENABLED") === "true") {

		$instrumentation ??= new CachedInstrumentation(
				'org.fox.tt-rss',
				null,
				'https://opentelemetry.io/schemas/1.32.0'
			);

		function _hook(CachedInstrumentation $instrumentation, ?string $class, string $function): void {
			hook(
				class: $class,
				function: $function,
				pre: static function ($sender, array $params, ?string $class, string $function, ?string $filename, ?int $lineno) use ($instrumentation) {
					$parentContext = Context::getCurrent();

					$sender_class_name = is_object($sender) ? get_class($sender) : $sender;

					$spanBuilder = $instrumentation
								->tracer()
								->spanBuilder("{$sender_class_name}::{$function}")
								->setParent($parentContext)
								->setSpanKind(SpanKind::KIND_CLIENT)
								->setAttribute('params', json_encode($params))
								->setAttribute(TraceAttributes::CODE_FUNCTION_NAME, $function)
								->setAttribute(TraceAttributes::CODE_FILE_PATH, $filename)
								->setAttribute(TraceAttributes::CODE_LINE_NUMBER, $lineno);

					$span = $spanBuilder->startSpan();
					$context = $span->storeInContext($parentContext);

					Context::storage()->attach($context);
				},
				post: static function ($sender, array $params, $returnValue, ?Throwable $exception) {
					$scope = Context::storage()->scope();
					$scope->detach();

					$span = Span::fromContext($scope->context());

					if ($exception) {
						$span->recordException($exception);
						$span->setStatus(StatusCode::STATUS_ERROR);
					}

					$span->end();
				}
			);
		}

		foreach ([Handler::class, Plugin::class] as $cl)
			foreach (array_diff(get_class_methods($cl), ["__construct"]) as $method)
				_hook($instrumentation, $cl, $method);

		/* _hook($instrumentation, null, "parse_url");
		_hook($instrumentation, null, "preg_match");
		_hook($instrumentation, null, "with_trailing_slash");
		_hook($instrumentation, null, "str_starts_with"); */

		hook(
			class: Router::class,
			function: 'handle_request',
			pre: static function ($sender, array $params, string $class, string $function, ?string $filename, ?int $lineno) {
				static $instrumentation;

				$instrumentation ??= new CachedInstrumentation(
					'org.fox.tt-rss.router',
					null,
					'https://opentelemetry.io/schemas/1.32.0'
				);

				$request = $params[0];

				$op = $request['op'] ?? '';
				$method = !empty($request['subop']) ?
					$request['subop'] :
					$request["method"] ?? false;

				if (!$method)
					$method = 'index';
				else
					$method = strtolower($method);

				$propagator = Globals::propagator();
				$parentContext = Context::getCurrent();

				$spanBuilder = $instrumentation
							->tracer()
							->spanBuilder(get_class($sender) . ": {$op}/{$method}")
							->setParent($parentContext)
							->setSpanKind(SpanKind::KIND_CLIENT)
							->setAttribute('op', $op)
							->setAttribute('method', $method)
							->setAttribute('id', $params[0]['id'] ?? '')
							->setAttribute(TraceAttributes::URL_QUERY, $_SERVER["REQUEST_URI"])
							->setAttribute(TraceAttributes::CODE_FUNCTION_NAME, sprintf('%s::%s', $class, $function))
							->setAttribute(TraceAttributes::CODE_FILE_PATH, $filename)
							->setAttribute(TraceAttributes::CODE_LINE_NUMBER, $lineno);

				$span = $spanBuilder->startSpan();
				$context = $span->storeInContext($parentContext);
				//$propagator->inject($request, HeadersPropagator::instance(), $context);

				Context::storage()->attach($context);
			},
			post: static function ($sender, array $params, $returnValue, ?Throwable $exception) {
				$scope = Context::storage()->scope();
				$scope->detach();

				$span = Span::fromContext($scope->context());

				if ($exception) {
					$span->recordException($exception);
					$span->setStatus(StatusCode::STATUS_ERROR);
				}

				$span->end();
			}
		);
	}
