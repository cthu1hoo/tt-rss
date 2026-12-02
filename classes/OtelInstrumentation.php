<?php
use OpenTelemetry\API\Instrumentation\CachedInstrumentation;
use OpenTelemetry\API\Trace\Span;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\Context\Context;
use OpenTelemetry\SemConv\TraceAttributes;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\SDK\Trace\SpanBuilder;

/** @disregard  P1010 */
use function OpenTelemetry\Instrumentation\hook;

class OtelInstrumentation {

    /** @var CachedInstrumentation */
    private $instrumentation;

    /** @var array{'op': string, 'method': string, 'id': string}|null */
    private static ?array $requestMeta = null;

    /** request metadata does not change while the request is being handled,
     * but this runs on every instrumented call
     *
     * @return array{'op': string, 'method': string, 'id': string}
     */
    static function request_meta(): array {
        if (self::$requestMeta !== null) {
            return self::$requestMeta;
        }

        $request = new Request();

        $op = strtolower($request->getString('op'));
        $id = $request->getString('id');

        $subop = $request->getString('subop');
        $method = !empty($subop) ? $subop : $request->getString('method');

        if (!$method)
            $method = 'index';
        else
            $method = strtolower($method);

        return self::$requestMeta = [
            'op' => $op,
            'id' => $id,
            'method' => $method,
        ];
    }

    static function _hook(CachedInstrumentation $instrumentation, ?string $class, string $function): void {
        /** @disregard  P1010 */
        hook(
            class: $class,
            function: $function,
            pre: static function ($sender, array $params, ?string $class, string $function, ?string $filename, ?int $lineno) use ($instrumentation) {
                $parentContext = Context::getCurrent();

                $sender_class_name = is_object($sender) ? get_class($sender) : $sender;

                ['op' => $op, 'method' => $method, 'id' => $id] = self::request_meta();

                $span_name = "{$sender_class_name}::{$function}";

                if (is_object($sender) && $sender instanceof Router) {
                    if ($op) {
                        $span_name .= ": {$op}/{$method}";

                        if ($id)
                            $span_name .= "/{$id}";
                    }
                }

                $spanBuilder = $instrumentation
                            ->tracer()
                            ->spanBuilder($span_name)
                            ->setAttribute('op', $op)
                            ->setAttribute('method', $method)
                            ->setAttribute('id', $id)
                            ->setParent($parentContext)
                            ->setSpanKind(SpanKind::KIND_CLIENT)
                            ->setAttribute(TraceAttributes::CODE_FUNCTION_NAME, $function)
                            ->setAttribute(TraceAttributes::CODE_FILE_PATH, $filename)
                            ->setAttribute(TraceAttributes::CODE_LINE_NUMBER, $lineno);

                for ($i = 0; $i < count($params); $i++)
                    if (!is_object($params[$i]) && !is_array($params[$i]))
                        $spanBuilder->setAttribute("param_{$i}", $params[$i]);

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

    function __construct() {
        $this->instrumentation = new CachedInstrumentation(
            'org.fox.tt-rss',
            null,
            'https://opentelemetry.io/schemas/1.32.0');

        foreach ([Handler::class, Plugin::class, Router::class, Scheduler::class, RSSUtils::class, CLI::class] as $cl)
            foreach (array_diff(get_class_methods($cl),
                    ["about", "api_version", "init", "__construct", "getInstance", "add_scheduled_task"]) as $method)
                self::_hook($this->instrumentation, $cl, $method);

        self::_hook($this->instrumentation, PluginHost::class, "chain_hooks_callback");
        self::_hook($this->instrumentation, PluginHost::class, "run_hooks_callback");
        self::_hook($this->instrumentation, PluginHost::class, "run_hooks_until");
        self::_hook($this->instrumentation, PluginHost::class, "run_hooks");

        foreach ([Feeds::class, Article::class, API::class, RPC::class] as $cl)
            foreach (array_diff(get_class_methods($cl), ["__construct"]) as $method)
                self::_hook($this->instrumentation, $cl, $method);

        /* _hook($instrumentation, null, "parse_url");
        _hook($instrumentation, null, "preg_match");
        _hook($instrumentation, null, "with_trailing_slash");
        _hook($instrumentation, null, "str_starts_with"); */

    }
}
