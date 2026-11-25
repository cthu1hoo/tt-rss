<?php

use PHPUnit\Framework\TestCase;

/**
 * Mock handler that implements IHandler for RouterRegistry testing.
 *
 * Used to verify the IHandler lifecycle (before → method)
 * without depending on real handler dependencies (PDO, Request, etc.).
 */
/**
 * @property-read string $calledMethod
 * @property-read bool $beforeResult
 */
class RouterRegistryTestHandler implements IHandler {
    /** @var list<string> */
    public static array $log = [];
    public string $calledMethod = '';
    /** @var array<string|int, mixed> */
    public array $receivedArgs = [];
    public bool $beforeResult = true;

    /**
     * @param array<string|int, mixed> $args
     */
    public function __construct(array $args) {
        self::$log[] = 'construct';
        $this->receivedArgs = $args;
    }

    public function before(string $method): bool {
        $this->calledMethod = $method;
        self::$log[] = "before($method)";
        return $this->beforeResult;
    }

    /**
     * @param array<string|int, mixed> $args
     */
    public function testMethod(array $args): mixed {
        self::$log[] = "testMethod(" . json_encode($args) . ")";
        return ['result' => 'ok', 'args' => $args];
    }

    public function stringMethod(string $arg): mixed {
        self::$log[] = "stringMethod($arg)";
        return ['result' => 'ok', 'arg' => $arg];
    }

    public static function resetLog(): void {
        self::$log = [];
    }
}

/**
 * Mock handler that denies the before() check.
 */
class RouterRegistryTestDeniedHandler implements IHandler {
    /**
     * @param array<string|int, mixed> $_args
     */
    public function __construct(array $_args) {}

    public function before(string $method): bool {
        return false;
    }

    /**
     * @param array<string|int, mixed> $args
     */
    public function testMethod(array $args): mixed {
        return ['result' => 'should-not-reach-here'];
    }
}

/**
 * Mock handler with CsrfIgnored attribute at class level.
 */
#[\CsrfIgnored]
class RouterRegistryTestCsrfExemptHandler implements IHandler {
    /**
     * @param array<string|int, mixed> $_args
     */
    public function __construct(array $_args) {}

    public function before(string $method): bool {
        return true;
    }

    /**
     * @param array<string|int, mixed> $args
     */
    public function testMethod(array $args): mixed {
        return ['result' => 'csrf-exempt'];
    }
}

/**
 * Mock handler with CsrfIgnored attribute at method level.
 */
class RouterRegistryTestCsrfExemptMethodHandler implements IHandler {
    /**
     * @param array<string|int, mixed> $_args
     */
    public function __construct(array $_args) {}

    public function before(string $method): bool {
        return true;
    }

    /**
     * @param array<string|int, mixed> $args
     */
    public function testMethod(array $args): mixed {
        return ['result' => 'csrf-exempt-method'];
    }

    /**
     * @param array<string|int, mixed> $args
     */
    #[\CsrfIgnored]
    public function exemptMethod(array $args): mixed {
        return ['result' => 'csrf-exempt-method'];
    }
}

/**
 * Mock handler with no-arg constructor (used when RouterRegistry
 * instantiates via ReflectionClass::newInstanceWithoutConstructor).
 */
class RouterRegistryTestNoArgHandler implements IHandler {
    /** @var list<string> */
    public static array $log = [];

    public function before(string $method): bool {
        self::$log[] = "before($method)";
        return true;
    }

    /**
     * @param array<string|int, mixed> $args
     */
    public function testMethod(array $args): mixed {
        self::$log[] = "testMethod";
        return ['ok' => true];
    }

    public static function resetLog(): void {
        self::$log = [];
    }
}

/**
 * Mock handler with a proper constructor (no CsrfIgnored).
 * Used for CSRF enforcement tests.
 */
class RouterRegistryTestCsrfProtectedHandler implements IHandler {
    /** @var list<string> */
    public static array $log = [];

    /**
     * @param array<string|int, mixed> $_args
     */
    public function __construct(array $_args) {
        self::$log[] = 'construct';
    }

    public function before(string $method): bool {
        self::$log[] = "before($method)";
        return true;
    }

    /**
     * @param array<string|int, mixed> $_args
     */
    public function testMethod(array $_args): mixed {
        return ['ok' => true];
    }

    public static function resetLog(): void {
        self::$log = [];
    }
}

/**
 * Mock handler for wildcard tests.
 */
class RouterRegistryTestWildcardHandler implements IHandler {
    public static string $wildcardArg = '';

    /**
     * @param array<string|int, mixed> $_args
     */
    public function __construct(array $_args) {}

    public function before(string $method): bool {
        return true;
    }

    public function catchall(string $arg): mixed {
        self::$wildcardArg = $arg;
        return ['wildcard' => $arg];
    }

    public static function reset(): void {
        self::$wildcardArg = '';
    }
}

/**
 * Mock handler with AuthRequired attribute.
 */
#[\AuthRequired]
class RouterRegistryTestAuthRequiredHandler implements IHandler {
    /** @param array<string|int,mixed> $_args */
    public function __construct(array $_args) {}
    public function before(string $method): bool { return true; }
    /** @param array<string|int,mixed> $args */
    public function testMethod(array $args): mixed { return ['ok' => true]; }
}

/**
 * Mock handler with AdminRequired attribute.
 */
#[\AdminRequired]
class RouterRegistryTestAdminRequiredHandler implements IHandler {
    /** @param array<string|int,mixed> $_args */
    public function __construct(array $_args) {}
    public function before(string $method): bool { return true; }
    /** @param array<string|int,mixed> $args */
    public function testMethod(array $args): mixed { return ['ok' => true]; }
}

/**
 * Mock handler which puts the auth attributes on the routed method instead of the class.
 */
class RouterRegistryTestMethodAuthHandler implements IHandler {
    /** @param array<string|int,mixed> $_args */
    public function __construct(array $_args) {}
    public function before(string $method): bool { return true; }

    /** @param array<string|int,mixed> $args */
    public function open(array $args): mixed { return ['ok' => true]; }

    /** @param array<string|int,mixed> $args */
    #[\AuthRequired]
    public function needsLogin(array $args): mixed { return ['ok' => true]; }

    /** @param array<string|int,mixed> $args */
    #[\AdminRequired]
    public function needsAdmin(array $args): mixed { return ['ok' => true]; }
}

/**
 * Tests for the RouterRegistry core routing mechanism.
 *
 * RouterRegistry provides a flexible routing mechanism for registering and
 * invoking IHandler instances. Routes are registered with a key and can be
 * invoked in a case-insensitive manner.
 */
final class RouterRegistryTest extends TestCase {

    /** every non-exempt route in these tests is invoked with a matching session token */
    private const CSRF_TOKEN = 'router_registry_test_csrf_token';

    protected function setUp(): void {
        $_SESSION['csrf_token'] = self::CSRF_TOKEN;
    }

    protected function tearDown(): void {
        unset($_SESSION['csrf_token']);
    }

    // =========================================================================
    // addRoute / addRouteMethod
    // =========================================================================

    public function test_addRoute_registers_route(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('users/list', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $routes = $registry->getRoutes();
        $this->assertContains('users/list', $routes);
    }

    public function test_addRoute_stores_case_insensitively(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('Users/List', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $routes = $registry->getRoutes();
        // Stored as lowercase
        $this->assertContains('users/list', $routes);
        $this->assertNotContains('Users/List', $routes);
    }

    public function test_addRoute_overwrites_existing_route(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestNoArgHandler::class, 'testMethod');
        $registry->addRoute('test/handler', RouterRegistryTestDeniedHandler::class, 'testMethod');

        $routes = $registry->getRoutes();
        $this->assertCount(1, $routes);
        $this->assertContains('test/handler', $routes);
    }

    // =========================================================================
    // getRoutes
    // =========================================================================

    public function test_getRoutes_returns_all_registered_routes(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('a/b', RouterRegistryTestNoArgHandler::class, 'testMethod');
        $registry->addRoute('c/d', RouterRegistryTestNoArgHandler::class, 'testMethod');
        $registry->addRoute('e/f', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $routes = $registry->getRoutes();
        $this->assertCount(3, $routes);
        $this->assertContains('a/b', $routes);
        $this->assertContains('c/d', $routes);
        $this->assertContains('e/f', $routes);
    }

    public function test_getRoutes_returns_empty_array_when_no_routes(): void {
        $registry = new RouterRegistry();
        $this->assertCount(0, $registry->getRoutes());
    }

    // =========================================================================
    // removeRoute
    // =========================================================================

    public function test_removeRoute_removes_existing_route(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('users/list', RouterRegistryTestNoArgHandler::class, 'testMethod');
        $registry->addRoute('users/delete', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $this->assertTrue($registry->removeRoute('users/list'));
        $this->assertCount(1, $registry->getRoutes());
        $this->assertNotContains('users/list', $registry->getRoutes());
        $this->assertContains('users/delete', $registry->getRoutes());
    }

    public function test_removeRoute_returns_false_for_nonexistent_route(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('a/b', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $this->assertFalse($registry->removeRoute('c/d'));
        $this->assertCount(1, $registry->getRoutes());
    }

    public function test_removeRoute_is_case_insensitive(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('Users/List', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $this->assertTrue($registry->removeRoute('users/list'));
        $this->assertCount(0, $registry->getRoutes());
    }

    // =========================================================================
    // hasRoute — exact match
    // =========================================================================

    public function test_hasRoute_exact_match(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('users/list', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $this->assertTrue($registry->hasRoute('users/list'));
        $this->assertTrue($registry->hasRoute('Users/List'));
        $this->assertTrue($registry->hasRoute('USERS/LIST'));
    }

    public function test_hasRoute_returns_false_for_unregistered_route(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('users/list', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $this->assertFalse($registry->hasRoute('users/delete'));
        $this->assertFalse($registry->hasRoute('feeds/view'));
    }

    // =========================================================================
    // hasRoute — wildcard match
    // =========================================================================

    public function test_hasRoute_wildcard_matches_prefix(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('pluginhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $this->assertTrue($registry->hasRoute('pluginhandler/myplugin'));
        $this->assertTrue($registry->hasRoute('pluginhandler/another'));
        $this->assertTrue($registry->hasRoute('PLUGINHANDLER/ANYTHING'));
    }

    public function test_hasRoute_wildcard_does_not_match_other_prefixes(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('pluginhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $this->assertFalse($registry->hasRoute('otherhandler/something'));
    }

    public function test_hasRoute_wildcard_does_not_match_without_slash(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('pluginhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');

        // "pluginhandler" without slash should not match "pluginhandler/*"
        $this->assertFalse($registry->hasRoute('pluginhandler'));
    }

    // =========================================================================
    // hasRoute — bare wildcard (*)
    // =========================================================================

    public function test_hasRoute_bare_wildcard_matches_any_route(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $this->assertTrue($registry->hasRoute('anyroute'));
        $this->assertTrue($registry->hasRoute('pluginhandler/myplugin'));
        $this->assertTrue($registry->hasRoute('getVersion'));
        $this->assertTrue($registry->hasRoute('GETVERSION'));
    }

    public function test_hasRoute_bare_wildcard_takes_no_exact_match(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('exact/route', RouterRegistryTestNoArgHandler::class, 'testMethod');
        $registry->addRoute('*', RouterRegistryTestWildcardHandler::class, 'catchall');

        // Exact matches still take priority
        $this->assertTrue($registry->hasRoute('exact/route'));
        // But bare wildcard matches everything else too
        $this->assertTrue($registry->hasRoute('other/route'));
    }

    // =========================================================================
    // invoke — basic invocation (using CsrfIgnored handler)
    // =========================================================================

    public function test_invoke_instantiates_handler_and_calls_method(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestCsrfExemptHandler::class, 'testMethod');

        $result = $registry->invoke('test/handler', ['key' => 'value'], 'any_token');

        $this->assertEquals(['result' => 'csrf-exempt'], $result);
    }

    public function test_invoke_is_case_insensitive(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestCsrfExemptHandler::class, 'testMethod');

        $result = $registry->invoke('TEST/HANDLER', [], 'any_token');

        $this->assertEquals(['result' => 'csrf-exempt'], $result);
    }

    public function test_invoke_passes_args_to_handler(): void {
        // The CsrfExemptHandler ignores args; use a handler that uses them
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestHandler::class, 'testMethod');

        // RouterRegistryTestHandler is not CSRF exempt, so it needs a matching token
        $result = $registry->invoke('test/handler', ['foo' => 'bar', 'num' => 42], self::CSRF_TOKEN);

        $this->assertEquals('bar', $result['args']['foo']);
        $this->assertEquals(42, $result['args']['num']);
    }

    // =========================================================================
    // invoke — IHandler lifecycle
    // =========================================================================

    public function test_invoke_calls_before_and_method(): void {
        RouterRegistryTestHandler::resetLog();
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestHandler::class, 'testMethod');

        $registry->invoke('test/handler', [], self::CSRF_TOKEN);

        $log = RouterRegistryTestHandler::$log;
        $this->assertContains('before(testMethod)', $log);
    }

    public function test_invoke_errors_when_before_returns_false(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestDeniedHandler::class, 'testMethod');

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("Handler method 'testMethod' denied by before() check.");
        $registry->invoke('test/handler', [], self::CSRF_TOKEN);
    }

    // =========================================================================
    // invoke — CSRF validation
    // =========================================================================

    public function test_invoke_skips_csrf_when_class_has_CsrfIgnored(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestCsrfExemptHandler::class, 'testMethod');

        // Should succeed even with empty/invalid CSRF token
        $result = $registry->invoke('test/handler', [], '');

        $this->assertEquals(['result' => 'csrf-exempt'], $result);
    }

    public function test_invoke_skips_csrf_when_method_has_CsrfIgnored(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestCsrfExemptMethodHandler::class, 'exemptMethod');

        // Should succeed even with empty/invalid CSRF token
        $result = $registry->invoke('test/handler', [], '');

        $this->assertEquals(['result' => 'csrf-exempt-method'], $result);
    }

    public function test_invoke_rejects_empty_csrf_token_when_session_has_none(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestCsrfProtectedHandler::class, 'testMethod');

        // validate_csrf() fails closed: no token in the session is not a match for ""
        unset($_SESSION['csrf_token']);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Unauthorized (CSRF)');
        $registry->invoke('test/handler', [], '');
    }

    public function test_invoke_rejects_invalid_csrf_token_on_non_exempt_handler(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestCsrfProtectedHandler::class, 'testMethod');

        // Set a valid CSRF token in session, then send a wrong one
        $_SESSION['csrf_token'] = 'valid_token_123';

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Unauthorized (CSRF)');
        $registry->invoke('test/handler', [], 'wrong_token');
    }

    public function test_invoke_accepts_valid_csrf_token_on_non_exempt_handler(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestCsrfProtectedHandler::class, 'testMethod');

        // Set a valid CSRF token in session and send the same one
        $_SESSION['csrf_token'] = 'valid_token_456';

        try {
            $result = $registry->invoke('test/handler', [], 'valid_token_456');
            $this->assertEquals(['ok' => true], $result);
        } finally {
            unset($_SESSION['csrf_token']); // clean up to avoid leaking to other tests
        }
    }

    // =========================================================================
    // invoke — wildcard routing
    // =========================================================================

    public function test_invoke_wildcard_passes_wildcard_arg_separately(): void {
        RouterRegistryTestWildcardHandler::reset();
        $registry = new RouterRegistry();
        $registry->addRoute('pluginhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $result = $registry->invoke('pluginhandler/myplugin', ['some' => 'data'], self::CSRF_TOKEN);

        $this->assertEquals(['wildcard' => 'myplugin'], $result);
        $this->assertEquals('myplugin', RouterRegistryTestWildcardHandler::$wildcardArg);
    }

    public function test_invoke_wildcard_case_insensitive(): void {
        RouterRegistryTestWildcardHandler::reset();
        $registry = new RouterRegistry();
        $registry->addRoute('pluginhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $result = $registry->invoke('PLUGINHANDLER/MyPluGin', [], self::CSRF_TOKEN);

        $this->assertEquals(['wildcard' => 'myplugin'], $result);
    }

    public function test_invoke_bare_wildcard_passes_route_as_arg(): void {
        RouterRegistryTestWildcardHandler::reset();
        $registry = new RouterRegistry();
        $registry->addRoute('*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $result = $registry->invoke('testPluginMethod', [], self::CSRF_TOKEN);

        $this->assertEquals(['wildcard' => 'testpluginmethod'], $result);
        $this->assertEquals('testpluginmethod', RouterRegistryTestWildcardHandler::$wildcardArg);
    }

    public function test_invoke_bare_wildcard_case_insensitive(): void {
        RouterRegistryTestWildcardHandler::reset();
        $registry = new RouterRegistry();
        $registry->addRoute('*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $result = $registry->invoke('TESTMETHOD', [], self::CSRF_TOKEN);

        $this->assertEquals(['wildcard' => 'testmethod'], $result);
    }

    // =========================================================================
    // invoke — glob pattern examples
    // =========================================================================

    public function test_invoke_glob_pattern_prefix_suffix(): void {
        RouterRegistryTestWildcardHandler::reset();
        $registry = new RouterRegistry();
        // Pattern like 'handler/method*' matches 'handler/methodfoo', 'handler/methodbar' etc.
        $registry->addRoute('handler/method*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $result = $registry->invoke('handler/methodfoo', [], self::CSRF_TOKEN);

        $this->assertEquals(['wildcard' => 'handler/methodfoo'], $result);
    }

    public function test_invoke_glob_pattern_mixed(): void {
        RouterRegistryTestWildcardHandler::reset();
        $registry = new RouterRegistry();
        // Pattern like 'plugin/*/method' matches 'plugin/foo/method', 'plugin/bar/method' etc.
        $registry->addRoute('plugin/*/method', RouterRegistryTestWildcardHandler::class, 'catchall');

        $result = $registry->invoke('plugin/foo/method', [], self::CSRF_TOKEN);

        $this->assertEquals(['wildcard' => 'plugin/foo/method'], $result);
    }

    // =========================================================================
    // invoke — error cases
    // =========================================================================

    public function test_invoke_errors_for_unregistered_route(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestNoArgHandler::class, 'testMethod');

        $this->expectException(RouteNotFoundException::class);
        $this->expectExceptionMessage("Route 'unknown/route' is not registered.");
        $registry->invoke('unknown/route', [], self::CSRF_TOKEN);
    }

    // =========================================================================
    // RouterRegistry_Backend route definitions
    // =========================================================================

    public function test_backend_registry_has_expected_route_count(): void {
        $registry = new RouterRegistry_Backend();
        $routes = $registry->getRoutes();

        // Count the routes from RouterRegistry_Backend::$definitions
        $reflection = new \ReflectionClass(RouterRegistry_Backend::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $this->assertCount(count($definitions), $routes);
    }

    public function test_backend_registry_routes_are_all_lowercase(): void {
        $registry = new RouterRegistry_Backend();
        $routes = $registry->getRoutes();

        foreach ($routes as $route) {
            $this->assertEquals(
                strtolower($route),
                $route,
                "Route '$route' should be lowercase"
            );
        }
    }

    public function test_backend_registry_route_definitions_reference_valid_classes(): void {
        $reflection = new \ReflectionClass(RouterRegistry_Backend::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $invalid = [];
        foreach ($definitions as $route => [$handlerClass, $method]) {
            if (!class_exists($handlerClass)) {
                $invalid[] = "$route: class '$handlerClass' does not exist";
            }
        }

        $this->assertEmpty($invalid, "Invalid handler classes found: " . implode(', ', $invalid));
    }

    public function test_backend_registry_route_definitions_reference_valid_methods(): void {
        $reflection = new \ReflectionClass(RouterRegistry_Backend::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $invalid = [];
        foreach ($definitions as $route => [$handlerClass, $method]) {
            if (!method_exists($handlerClass, $method)) {
                $invalid[] = "$route: method '$handlerClass::$method()' does not exist";
            }
        }

        $this->assertEmpty($invalid, "Invalid handler methods found: " . implode(', ', $invalid));
    }

    public function test_backend_registry_has_pluginhandler_wildcard(): void {
        $registry = new RouterRegistry_Backend();
        $this->assertTrue($registry->hasRoute('pluginhandler/myplugin'));
        $this->assertTrue($registry->hasRoute('pluginhandler/another_plugin'));
    }

    public function test_backend_registry_has_expected_routes(): void {
        $registry = new RouterRegistry_Backend();

        // Verify a sample of key routes exist
        $this->assertTrue($registry->hasRoute('article/redirect'));
        $this->assertTrue($registry->hasRoute('feeds/view'));
        $this->assertTrue($registry->hasRoute('feeds/subscribetofeed'));
        $this->assertTrue($registry->hasRoute('pref_feeds/editfeed'));
        $this->assertTrue($registry->hasRoute('pref_feeds/batchsubscribe'));
        $this->assertTrue($registry->hasRoute('pref_filters/testfilterdo'));
        $this->assertTrue($registry->hasRoute('rpc/mark'));
        $this->assertTrue($registry->hasRoute('opml/export'));
        $this->assertTrue($registry->hasRoute('pref_prefs/logout'));
    }

    // =========================================================================
    // RouterRegistry_Public route definitions
    // =========================================================================

    public function test_public_registry_has_expected_route_count(): void {
        $registry = new RouterRegistry_Public();
        $routes = $registry->getRoutes();

        $reflection = new \ReflectionClass(RouterRegistry_Public::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $this->assertCount(count($definitions), $routes);
    }

    public function test_public_registry_route_definitions_reference_valid_classes(): void {
        $reflection = new \ReflectionClass(RouterRegistry_Public::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $invalid = [];
        foreach ($definitions as $route => [$handlerClass, $method]) {
            if (!class_exists($handlerClass)) {
                $invalid[] = "$route: class '$handlerClass' does not exist";
            }
        }

        $this->assertEmpty($invalid, "Invalid handler classes found: " . implode(', ', $invalid));
    }

    public function test_public_registry_route_definitions_reference_valid_methods(): void {
        $reflection = new \ReflectionClass(RouterRegistry_Public::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $invalid = [];
        foreach ($definitions as $route => [$handlerClass, $method]) {
            if (!method_exists($handlerClass, $method)) {
                $invalid[] = "$route: method '$handlerClass::$method()' does not exist";
            }
        }

        $this->assertEmpty($invalid, "Invalid handler methods found: " . implode(', ', $invalid));
    }

    public function test_public_registry_has_expected_routes(): void {
        $registry = new RouterRegistry_Public();

        $this->assertTrue($registry->hasRoute('rss'));
        $this->assertTrue($registry->hasRoute('login'));
        $this->assertTrue($registry->hasRoute('forgotpass'));
        $this->assertTrue($registry->hasRoute('healthcheck'));
        $this->assertTrue($registry->hasRoute('feed_icon'));
    }

    // =========================================================================
    // RouterRegistry_API route definitions
    // =========================================================================

    public function test_api_registry_has_expected_route_count(): void {
        $registry = new RouterRegistry_API();
        $routes = $registry->getRoutes();

        $reflection = new \ReflectionClass(RouterRegistry_API::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $this->assertCount(count($definitions), $routes);
    }

    public function test_api_registry_route_definitions_reference_valid_classes(): void {
        $reflection = new \ReflectionClass(RouterRegistry_API::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $invalid = [];
        foreach ($definitions as $route => [$handlerClass, $method]) {
            if (!class_exists($handlerClass)) {
                $invalid[] = "$route: class '$handlerClass' does not exist";
            }
        }

        $this->assertEmpty($invalid, "Invalid handler classes found: " . implode(', ', $invalid));
    }

    public function test_api_registry_route_definitions_reference_valid_methods(): void {
        $reflection = new \ReflectionClass(RouterRegistry_API::class);
        $prop = $reflection->getProperty('definitions');
        $prop->setAccessible(true);
        $definitions = $prop->getValue();

        $invalid = [];
        foreach ($definitions as $route => [$handlerClass, $method]) {
            if (!method_exists($handlerClass, $method)) {
                $invalid[] = "$route: method '$handlerClass::$method()' does not exist";
            }
        }

        $this->assertEmpty($invalid, "Invalid handler methods found: " . implode(', ', $invalid));
    }

    public function test_api_registry_has_expected_routes(): void {
        $registry = new RouterRegistry_API();

        $this->assertTrue($registry->hasRoute('getVersion'));
        $this->assertTrue($registry->hasRoute('getUnread'));
        $this->assertTrue($registry->hasRoute('getCounters'));
        $this->assertTrue($registry->hasRoute('getFeeds'));
        $this->assertTrue($registry->hasRoute('subscribeToFeed'));
        $this->assertTrue($registry->hasRoute('getHeadlines'));
        $this->assertTrue($registry->hasRoute('login'));
        $this->assertTrue($registry->hasRoute('logout'));
    }

    // =========================================================================
    // Edge cases
    // =========================================================================

    public function test_multiple_wildcard_routes(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('pluginhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');
        $registry->addRoute('otherhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $this->assertTrue($registry->hasRoute('pluginhandler/a'));
        $this->assertTrue($registry->hasRoute('otherhandler/b'));
        // Wildcard matches any path starting with prefix/
        $this->assertTrue($registry->hasRoute('pluginhandler/a/b'));
    }

    public function test_removeRoute_does_not_affect_wildcard_routes(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('pluginhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');

        // Removing a non-wildcard route should not affect wildcard
        $this->assertFalse($registry->removeRoute('pluginhandler/specific'));
        $this->assertTrue($registry->hasRoute('pluginhandler/something'));
    }

    public function test_invoke_with_empty_args(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestHandler::class, 'testMethod');

        $result = $registry->invoke('test/handler', [], self::CSRF_TOKEN);

        $this->assertEquals([], $result['args']);
    }

    public function test_invoke_with_nested_args(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/handler', RouterRegistryTestHandler::class, 'testMethod');

        $args = ['ids' => [1, 2, 3], 'options' => ['foo' => 'bar']];
        $result = $registry->invoke('test/handler', $args, self::CSRF_TOKEN);

        $this->assertEquals([1, 2, 3], $result['args']['ids']);
        $this->assertEquals(['foo' => 'bar'], $result['args']['options']);
    }

    public function test_hasRoute_with_mixed_exact_and_wildcard(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('api/v1/users', RouterRegistryTestNoArgHandler::class, 'testMethod');
        $registry->addRoute('pluginhandler/*', RouterRegistryTestWildcardHandler::class, 'catchall');

        $this->assertTrue($registry->hasRoute('api/v1/users'));
        $this->assertTrue($registry->hasRoute('pluginhandler/myplugin'));
        $this->assertFalse($registry->hasRoute('api/v2/users'));
    }

    // =========================================================================
    // invoke — attribute-based authentication
    // =========================================================================

    public function test_auth_required_denies_unauthenticated(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/auth', RouterRegistryTestAuthRequiredHandler::class, 'testMethod');

        // Simulate no session (the CSRF token still has to be valid for the CSRF check to pass)
        $_SESSION = ['csrf_token' => self::CSRF_TOKEN];

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("requires authentication");
        $registry->invoke('test/auth', [], self::CSRF_TOKEN);
    }

    public function test_auth_required_allows_authenticated(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/auth', RouterRegistryTestAuthRequiredHandler::class, 'testMethod');

        $_SESSION = ['uid' => 1, 'access_level' => 0, 'csrf_token' => self::CSRF_TOKEN];

        $result = $registry->invoke('test/auth', [], self::CSRF_TOKEN);
        $this->assertEquals(['ok' => true], $result);
    }

    public function test_admin_required_denies_non_admin(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/admin', RouterRegistryTestAdminRequiredHandler::class, 'testMethod');

        $_SESSION = ['uid' => 1, 'access_level' => 0, 'csrf_token' => self::CSRF_TOKEN];

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("requires admin access");
        $registry->invoke('test/admin', [], self::CSRF_TOKEN);
    }

    public function test_admin_required_denies_unauthenticated(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/admin', RouterRegistryTestAdminRequiredHandler::class, 'testMethod');

        $_SESSION = ['csrf_token' => self::CSRF_TOKEN];

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("requires admin access");
        $registry->invoke('test/admin', [], self::CSRF_TOKEN);
    }

    public function test_admin_required_allows_admin(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/admin', RouterRegistryTestAdminRequiredHandler::class, 'testMethod');

        $_SESSION = ['uid' => 1, 'access_level' => 10, 'csrf_token' => self::CSRF_TOKEN];

        $result = $registry->invoke('test/admin', [], self::CSRF_TOKEN);
        $this->assertEquals(['ok' => true], $result);
    }

    // =========================================================================
    // invoke — method level auth attributes must not be ignored
    // =========================================================================

    public function test_method_level_auth_required_denies_unauthenticated(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/mauth', RouterRegistryTestMethodAuthHandler::class, 'needsLogin');

        $_SESSION = ['csrf_token' => self::CSRF_TOKEN];

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("requires authentication");
        $registry->invoke('test/mauth', [], self::CSRF_TOKEN);
    }

    public function test_method_level_auth_required_allows_authenticated(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/mauth', RouterRegistryTestMethodAuthHandler::class, 'needsLogin');

        $_SESSION = ['uid' => 1, 'access_level' => 0, 'csrf_token' => self::CSRF_TOKEN];

        $this->assertEquals(['ok' => true], $registry->invoke('test/mauth', [], self::CSRF_TOKEN));
    }

    public function test_method_level_admin_required_denies_non_admin(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/madmin', RouterRegistryTestMethodAuthHandler::class, 'needsAdmin');

        $_SESSION = ['uid' => 1, 'access_level' => 0, 'csrf_token' => self::CSRF_TOKEN];

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("requires admin access");
        $registry->invoke('test/madmin', [], self::CSRF_TOKEN);
    }

    public function test_method_without_auth_attribute_stays_open(): void {
        $registry = new RouterRegistry();
        $registry->addRoute('test/mopen', RouterRegistryTestMethodAuthHandler::class, 'open');

        $_SESSION = ['csrf_token' => self::CSRF_TOKEN];

        $this->assertEquals(['ok' => true], $registry->invoke('test/mopen', [], self::CSRF_TOKEN));
    }
}
