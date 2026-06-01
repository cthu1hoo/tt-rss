<?php
/**
 * RouterRegistry provides a flexible routing mechanism for registering and
 * invoking IHandler instances. Routes are registered with a key and can be
 * invoked in a case-insensitive manner. Handler classes are instantiated
 * lazily on invoke() rather than at registration time.
 *
 * Routes support glob-like wildcards via fnmatch():
 *   - wildcard pattern matches any route (catch-all)
 *   - prefix/wildcard matches any route starting with prefix/
 *   - plugin/wildcard/method matches plugin/foo/method etc.
 *
 * See fnmatch() documentation for supported patterns.
 *
 * The registry handles the IHandler lifecycle: attribute checks -> before() -> method().
 *
 * Authentication is enforced via class attributes:
 *   - #[AuthRequired]  → requires a valid session (uid present)
 *   - #[AdminRequired] → requires admin access level (>= 10)
 *
 * The before() hook is retained for backward compatibility (e.g., API handler).
 *
 * Throws typed exceptions with HTTP status codes:
 *   - RouteNotFoundException (404) when route is not registered
 *   - UnauthorizedException (401) when CSRF validation fails
 *   - ForbiddenException (403) when before() denies the request
 *
 * Example usage:
 *     $registry = new RouterRegistry();
 *     $registry->addRoute('users/list', UserHandler::class, 'list');
 *     $registry->addRoute('pluginhandler/*', PluginHandler::class, 'catchall');
 *     $registry->invoke('Users/List');        // exact match
 *     $registry->invoke('pluginhandler/foo'); // wildcard match
 */
require_once __DIR__ . '/RouterExceptions.php';

class RouterRegistry {
    /**
     * @var array<string, array{class-string, string}> Map of lowercased route keys to [handler class, method] tuples
     */
    protected array $routes = [];

    /**
     * Register a handler class for a given route key.
     *
     * The handler class is instantiated lazily when the route is invoked,
     * not at registration time.
     *
     * @param string $route      The route identifier (case-insensitive)
     * @param class-string $handlerClass  The handler class name (should implement IHandler)
     * @param string $method     The method name to invoke on the handler
     */
    public function addRoute(string $route, string $handlerClass, string $method): void {
        $lowerRoute = strtolower($route);
        $this->routes[$lowerRoute] = [$handlerClass, $method];
    }

    /**
     * Register a handler class and method for a route.
     * Alias for addRoute(); kept for API compatibility.
     *
     * The handler class is instantiated lazily when the route is invoked.
     *
     * @param string $route        The route identifier (case-insensitive)
     * @param class-string $handlerClass  The handler class name
     * @param string $method       The method name to invoke
     */
    public function addRouteMethod(string $route, string $handlerClass, string $method): void {
        $this->addRoute($route, $handlerClass, $method);
    }

    /**
     * Invoke a handler by route key (case-insensitive).
     *
     * Instantiates the handler class lazily (no constructor) and executes
     * the IHandler lifecycle: attribute checks -> before($method) -> $method(...).
     * Authentication is enforced via #[AuthRequired] / #[AdminRequired] attributes.
     * The before() hook is retained for backward compatibility.
     * If auth is denied, a ForbiddenException is thrown.
     *
     * @param string $route The route identifier
     * @param array<mixed> $args Arguments to pass to the handler method
     * @param string $csrf_token CSRF token for validation
     * @return mixed The handler's return value
     * @throws RouteNotFoundException If the route is not registered (HTTP 404)
     * @throws UnauthorizedException If CSRF validation fails (HTTP 401)
     * @throws ForbiddenException If auth attributes deny the request (HTTP 403)
     * @throws \ReflectionException If the handler class cannot be instantiated
     */
    public function invoke(string $route, array $args, string $csrf_token): mixed {
        $lowerRoute = strtolower($route);
        $wildcardArg = null;
        $handlerClass = '';
        $method = '';

        // Check for exact match first
        if (isset($this->routes[$lowerRoute])) {
            [$handlerClass, $method] = $this->routes[$lowerRoute];
        } else {
            // Check for glob wildcard patterns (e.g., handler/* or *)
            foreach ($this->routes as $registeredRoute => [$hClass, $m]) {
                if (fnmatch($registeredRoute, $lowerRoute, FNM_CASEFOLD)) {
                    // Extract wildcard portion as argument
                    $wildcardArg = $lowerRoute;
                    if (str_ends_with($registeredRoute, '/*')) {
                        $prefix = substr($registeredRoute, 0, -2);
                        $wildcardArg = substr($lowerRoute, strlen($prefix) + 1);
                    }
                    $handlerClass = $hClass;
                    $method = $m;
                    break;
                }
            }

            if ($handlerClass === '') {
                user_error("Route not found: {$route}.", E_USER_WARNING);
                throw new RouteNotFoundException("Route '{$route}' is not registered.");
            }
        }

        // Lazily instantiate the handler (no constructor, per IHandler contract)
        $reflector = new ReflectionClass($handlerClass);
        $handler = $reflector->newInstanceWithoutConstructor();

        $csrf_exempt = false;
        if ($reflector->getAttributes(CsrfIgnored::class)) {
            $csrf_exempt = true;
        } else {
            try {
                $methodReflection = new ReflectionMethod($handler, $method);
                $csrf_exempt = (bool) $methodReflection->getAttributes(CsrfIgnored::class);
            } catch (ReflectionException) {
                // Method not found on handler — will be caught later
            }
        }

        // CSRF validation (skip if handler has CsrfIgnored attribute)
        if (!validate_csrf($csrf_token) && !$csrf_exempt) {
            user_error("Rejected route {$handlerClass}/{$method}: invalid CSRF token.", E_USER_WARNING);
            throw new UnauthorizedException("Unauthorized (CSRF)");
        }

        /** @var Handler $handler */
        $handler->__construct($args);

        // Authentication checks via class attributes
        $attrs = $reflector->getAttributes();
        foreach ($attrs as $attr) {
            $name = $attr->getName();
            if ($name === AuthRequired::class) {
                if (empty($_SESSION['uid'])) {
                    user_error("Rejected route {$handlerClass}/{$method}: requires authentication.", E_USER_WARNING);
                    throw new ForbiddenException("Handler method '{$method}' requires authentication.");
                }
            } elseif ($name === AdminRequired::class) {
                if (empty($_SESSION['uid']) || ($_SESSION['access_level'] ?? 0) < UserHelper::ACCESS_LEVEL_ADMIN) {
                    user_error("Rejected route {$handlerClass}/{$method}: requires admin access.", E_USER_WARNING);
                    throw new ForbiddenException("Handler method '{$method}' requires admin access.");
                }
            }
        }

        // Legacy before() hook — kept for API compatibility
        if ($handler->before($method) === false) {
            user_error("Rejected route {$handlerClass}/{$method}: denied by before() check.", E_USER_WARNING);
            throw new ForbiddenException("Handler method '{$method}' denied by before() check.");
        }

        // Invoke the handler method
        if ($wildcardArg !== null) {
            $result = $handler->$method($wildcardArg);
        } else {
            $result = $handler->$method($args);
        }

        return $result;
    }

    /**
     * Check if a route is registered, including wildcard patterns.
     *
     * @param string $route The route identifier
     * @return bool
     */
    public function hasRoute(string $route): bool {
        $lowerRoute = strtolower($route);

        if (isset($this->routes[$lowerRoute])) {
            return true;
        }

        // Check for glob wildcard patterns (e.g., handler/* or *)
        foreach ($this->routes as $registeredRoute => [$handlerClass, $method]) {
            if (fnmatch($registeredRoute, $lowerRoute, FNM_CASEFOLD)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Remove a route.
     *
     * @param string $route The route identifier
     * @return bool Whether the route was removed
     */
    public function removeRoute(string $route): bool {
        $lowerRoute = strtolower($route);

        if (isset($this->routes[$lowerRoute])) {
            unset($this->routes[$lowerRoute]);

            return true;
        }

        return false;
    }

    /**
     * Get all registered route keys.
     *
     * @return array<int, string>
     */
    public function getRoutes(): array {
        return array_keys($this->routes);
    }
}
