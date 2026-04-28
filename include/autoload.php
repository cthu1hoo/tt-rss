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

	if (extension_loaded("opentelemetry")) {

		hook(
			class: null,
			function: 'init_plugins',
			pre: static function ($sender, array $params, ?string $class, string $function, ?string $filename, ?int $lineno) {
				static $instrumentation;

				$instrumentation ??= new CachedInstrumentation(
					'org.fox.tt-rss.rssutils',
					null,
					'https://opentelemetry.io/schemas/1.32.0'
				);

				$parentContext = Context::getCurrent();

				$spanBuilder = $instrumentation
							->tracer()
							->spanBuilder($function)
							->setParent($parentContext)
							->setSpanKind(SpanKind::KIND_CLIENT)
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

		hook(
			class: PluginHost::class,
			function: 'load',
			pre: static function ($sender, array $params, string $class, string $function, ?string $filename, ?int $lineno) {
				static $instrumentation;

				$instrumentation ??= new CachedInstrumentation(
					'org.fox.tt-rss.rssutils',
					null,
					'https://opentelemetry.io/schemas/1.32.0'
				);

				$parentContext = Context::getCurrent();

				$spanBuilder = $instrumentation
							->tracer()
							->spanBuilder(get_class($sender) . "::{$function}")
							->setParent($parentContext)
							->setSpanKind(SpanKind::KIND_CLIENT)
							->setAttribute(TraceAttributes::CODE_FUNCTION_NAME, sprintf('%s::%s', $class, $function))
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

		hook(
			class: PluginHost::class,
			function: 'chain_hooks_callback',
			pre: static function ($sender, array $params, string $class, string $function, ?string $filename, ?int $lineno) {
				static $instrumentation;

				$instrumentation ??= new CachedInstrumentation(
					'org.fox.tt-rss.rssutils',
					null,
					'https://opentelemetry.io/schemas/1.32.0'
				);

				$parentContext = Context::getCurrent();

				$spanBuilder = $instrumentation
							->tracer()
							->spanBuilder(get_class($sender) . "::{$function}")
							->setParent($parentContext)
							->setSpanKind(SpanKind::KIND_CLIENT)
							->setAttribute('params', json_encode($params))
							->setAttribute(TraceAttributes::CODE_FUNCTION_NAME, sprintf('%s::%s', $class, $function))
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

		hook(
			class: Db::class,
			function: 'pdo_connect',
			pre: static function ($sender, array $params, string $class, string $function, ?string $filename, ?int $lineno) {
				static $instrumentation;

				$instrumentation ??= new CachedInstrumentation(
					'org.fox.tt-rss.rssutils',
					null,
					'https://opentelemetry.io/schemas/1.32.0'
				);

				$parentContext = Context::getCurrent();

				$spanBuilder = $instrumentation
							->tracer()
							->spanBuilder(get_class($sender) . "::{$function}")
							->setParent($parentContext)
							->setSpanKind(SpanKind::KIND_CLIENT)
							->setAttribute(TraceAttributes::CODE_FUNCTION_NAME, sprintf('%s::%s', $class, $function))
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

		hook(
			class: Plugin::class,
			function: 'init',
			pre: static function ($sender, array $params, string $class, string $function, ?string $filename, ?int $lineno) {
				static $instrumentation;

				$instrumentation ??= new CachedInstrumentation(
					'org.fox.tt-rss.rssutils',
					null,
					'https://opentelemetry.io/schemas/1.32.0'
				);

				$parentContext = Context::getCurrent();

				$spanBuilder = $instrumentation
							->tracer()
							->spanBuilder(get_class($sender) . "::{$function}")
							->setParent($parentContext)
							->setSpanKind(SpanKind::KIND_CLIENT)
							->setAttribute(TraceAttributes::CODE_FUNCTION_NAME, sprintf('%s::%s', $class, $function))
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

		hook(
			class: RSSUtils::class,
			function: 'update_rss_feed',
			pre: static function ($sender, array $params, string $class, string $function, ?string $filename, ?int $lineno) {
				static $instrumentation;

				$instrumentation ??= new CachedInstrumentation(
					'org.fox.tt-rss.rssutils',
					null,
					'https://opentelemetry.io/schemas/1.32.0'
				);

				$parentContext = Context::getCurrent();

				$spanBuilder = $instrumentation
							->tracer()
							->spanBuilder("{$class}::{$function}")
							->setParent($parentContext)
							->setSpanKind(SpanKind::KIND_CLIENT)
							->setAttribute(TraceAttributes::CODE_FUNCTION_NAME, sprintf('%s::%s', $class, $function))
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
