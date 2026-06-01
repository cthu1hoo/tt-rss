<?php
/**
 * RouterRegistry provides a flexible routing mechanism for registering and
 * invoking IHandler instances. Routes are registered with a key and can be
 * invoked in a case-insensitive manner. Handler classes are instantiated
 * lazily on invoke() rather than at registration time.
 *
 * The registry handles the IHandler lifecycle: before() → method() → after().
 *
 * Throws typed exceptions with HTTP status codes:
 *   - RouteNotFoundException (404) when route is not registered
 *   - UnauthorizedException (401) when CSRF validation fails
 *   - ForbiddenException (403) when before() denies the request
 *
 * Example usage:
 *     $registry = new RouterRegistry();
 *     $registry->addRoute('users/list', UserHandler::class, 'list');
 *     $registry->invoke('Users/List'); // case-insensitive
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
     * the IHandler lifecycle: before($method) → $method(...) → after().
     * If before() returns false, a ForbiddenException is thrown.
     *
     * @param string $route The route identifier
     * @param array<mixed> $args Arguments to pass to the handler method
     * @param string $csrf_token CSRF token for validation
     * @return mixed The handler's return value
     * @throws RouteNotFoundException If the route is not registered (HTTP 404)
     * @throws UnauthorizedException If CSRF validation fails (HTTP 401)
     * @throws ForbiddenException If before() denies the request (HTTP 403)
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
            // Check for wildcard patterns (e.g., handler/* or *)
            foreach ($this->routes as $registeredRoute => [$hClass, $m]) {
                if ($registeredRoute === '*') {
                    // Bare wildcard matches any route
                    $wildcardArg = $lowerRoute;
                    $handlerClass = $hClass;
                    $method = $m;
                    break;
                } elseif (str_ends_with($registeredRoute, '/*')) {
                    $prefix = substr($registeredRoute, 0, -2);
                    $prefixLower = strtolower($prefix);
                    if (str_starts_with($lowerRoute, $prefixLower . '/')) {
                        $wildcardArg = substr($lowerRoute, strlen($prefixLower) + 1);
                        $handlerClass = $hClass;
                        $method = $m;
                        break;
                    }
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

        // IHandler lifecycle: before() check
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

        // Invoke final lifecycle method
        $handler->after();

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

        // Check for wildcard patterns (e.g., handler/* or *)
        foreach ($this->routes as $registeredRoute => [$handlerClass, $method]) {
            if ($registeredRoute === '*') {
                // Bare wildcard matches any route
                return true;
            } elseif (str_ends_with($registeredRoute, '/*')) {
                $prefix = substr($registeredRoute, 0, -2);
                $prefixLower = strtolower($prefix);
                if (str_starts_with($lowerRoute, $prefixLower . '/')) {
                    return true;
                }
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
