<?php
/** @group integration */
/**
 * Regression tests for the authenticated backend plugin route
 * (backend.php?op=PluginHandler → PluginHandler::catchall).
 *
 * Only methods explicitly annotated with #[\BackendMethod] may be invoked
 * through that route; every other public plugin method (hooks, lifecycle
 * methods, PluginHost-facing helpers, internal helpers) must be rejected.
 *
 * @see \PluginHandler::catchall()
 * @see \PluginHost::get_method_url()
 * @see \Controls\pluginhandler_tags()
 */
final class PluginHandlerTest extends HandlerTestCase {

    private const FIXTURE = 'PluginHandlerTestFixture';

    private PluginHandlerTestFixture $fixture;

    protected function setUp(): void {
        parent::setUp();

        $this->fixture = new PluginHandlerTestFixture();

        $host = PluginHost::getInstance();
        $prop = new ReflectionProperty($host, 'plugins');
        $prop->setAccessible(true);
        $plugins = $prop->getValue($host);
        $plugins[strtolower(self::FIXTURE)] = $this->fixture;
        $prop->setValue($host, $plugins);
    }

    protected function tearDown(): void {
        $host = PluginHost::getInstance();
        $prop = new ReflectionProperty($host, 'plugins');
        $prop->setAccessible(true);
        $plugins = $prop->getValue($host);
        unset($plugins[strtolower(self::FIXTURE)]);
        $prop->setValue($host, $plugins);

        parent::tearDown();
    }

    /**
     * Rejections are reported via user_error(); PHPUnit turns E_USER_WARNING into
     * a test error, so run the callable with a temporary handler installed.
     *
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    private function ignoringWarnings(callable $fn): mixed {
        set_error_handler(function (int $severity, string $message, string $file = '', int $line = 0): bool {
            return true;
        });

        try {
            return $fn();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array{response: array<int|string, mixed>|null, body: string}
     */
    private function callPluginMethod(string $plugin, string $method, array $params = []): array {
        return $this->ignoringWarnings(fn() =>
            $this->invokeHandler('PluginHandler', $method, array_merge($params, ['plugin' => $plugin])));
    }

    /**
     * invokeHandler() wraps everything as {response, body}; the plugin route answers
     * with a flat {error: {code, params}} document.
     *
     * @param array{response: array<int|string, mixed>|null, body: string} $r
     */
    private function assertPluginRouteError(array $r, string $code, string $message = ''): void {
        $this->assertIsArray($r['response'], "no JSON response for rejected call: $message");
        $this->assertEquals($code, $r['response']['error']['code'] ?? null, $message);
    }

    public function test_annotated_method_is_invoked(): void {
        $r = $this->callPluginMethod(self::FIXTURE, 'backendAction');

        $this->assertTrue($this->fixture->backendActionCalled,
            "#[\\BackendMethod] method should be reachable through the backend plugin route");
        $this->assertStringContainsString('BACKEND_METHOD_MARKER', $r['body']);
    }

    public function test_unannotated_public_method_is_rejected(): void {
        $r = $this->callPluginMethod(self::FIXTURE, 'notAnEndpoint');

        $this->assertFalse($this->fixture->notAnEndpointCalled);
        $this->assertPluginRouteError($r, Errors::E_UNAUTHORIZED);
        $this->assertStringNotContainsString('NOT_AN_ENDPOINT_MARKER', $r['body']);
    }

    /**
     * hook_* and lifecycle/helper methods are reachable on every plugin object,
     * which is exactly what made the route dangerous (§10 of SECURITY_PLAN.md).
     */
    public function test_hook_and_lifecycle_methods_are_rejected(): void {
        foreach (['hook_article_filter', 'hook_house_keeping', 'hook_auth_user', 'hook_post_logout',
                  'authenticate', 'init', 'about', 'api_version', 'flags',
                  'get_js', 'get_css', 'get_prefs_js', 'get_login_js'] as $method) {
            $r = $this->callPluginMethod(self::FIXTURE, $method);
            $this->assertPluginRouteError($r, Errors::E_UNAUTHORIZED,
                "Method '$method' must not be callable through the backend plugin route");
        }

        $this->assertFalse($this->fixture->initCalled);
        $this->assertFalse($this->fixture->hookCalled);
        // auth plugins override authenticate() and would otherwise be invocable
        // with all-default arguments from any authenticated session
        $this->assertFalse($this->fixture->authenticateCalled);
    }

    /**
     * Route matching lowercases the method name, so the lookup is case
     * insensitive — an annotation must still be required.
     */
    public function test_annotated_method_reachable_via_lowercase_route(): void {
        $r = $this->callPluginMethod(self::FIXTURE, 'annotatedmixedcase');

        $this->assertTrue($this->fixture->mixedCaseCalled);
        $this->assertStringContainsString('MIXED_CASE_MARKER', $r['body']);
    }

    public function test_unknown_plugin_still_reports_unknown_plugin(): void {
        $r = $this->callPluginMethod('no_such_plugin', 'backendAction');
        $this->assertPluginRouteError($r, Errors::E_UNKNOWN_PLUGIN);
    }

    public function test_unknown_method_reports_unknown_method(): void {
        $r = $this->callPluginMethod(self::FIXTURE, 'definitelyNotThere');
        $this->assertPluginRouteError($r, Errors::E_UNKNOWN_METHOD);
    }

    // ── URL/tag helpers must fail on unannotated methods ──

    public function test_get_method_url_returns_null_without_attribute(): void {
        $host = PluginHost::getInstance();

        // user_error() is expected — see ignoringWarnings()
        self::assertNull($this->ignoringWarnings(fn() => $host->get_method_url($this->fixture, 'notAnEndpoint')));
    }

    public function test_get_method_url_returns_url_with_attribute(): void {
        $url = PluginHost::getInstance()->get_method_url($this->fixture, 'backendAction', ['id' => 5]);

        $this->assertNotNull($url);
        $this->assertStringContainsString('op=pluginhandler', $url);
        $this->assertStringContainsString('plugin=' . strtolower(self::FIXTURE), $url);
        $this->assertStringContainsString('method=backendAction', $url);
        $this->assertStringContainsString('id=5', $url);
    }

    public function test_pluginhandler_tags_throws_without_attribute(): void {
        $this->expectException(InvalidArgumentException::class);
        \Controls\pluginhandler_tags($this->fixture, 'notAnEndpoint');
    }

    public function test_pluginhandler_tags_emits_hidden_fields_with_attribute(): void {
        $tags = \Controls\pluginhandler_tags($this->fixture, 'backendAction');

        $this->assertStringContainsString('name="op"', $tags);
        $this->assertStringContainsString('value="PluginHandler"', $tags);
        $this->assertStringContainsString('value="' . strtolower(self::FIXTURE) . '"', $tags);
        $this->assertStringContainsString('value="backendAction"', $tags);
    }

    public function test_is_backend_method_reflects_attribute_only(): void {
        self::assertTrue(PluginHost::is_backend_method($this->fixture, 'backendAction'));
        self::assertTrue(PluginHost::is_backend_method($this->fixture, 'annotatedMixedCase'));
        self::assertFalse(PluginHost::is_backend_method($this->fixture, 'notAnEndpoint'));
        self::assertFalse(PluginHost::is_backend_method($this->fixture, 'hook_article_filter'));
        self::assertFalse(PluginHost::is_backend_method($this->fixture, 'nonexistentMethod'));
    }
}

/**
 * Fixture plugin exercising the backend plugin route.
 */
class PluginHandlerTestFixture extends Plugin {
    public bool $backendActionCalled = false;
    public bool $mixedCaseCalled = false;
    public bool $notAnEndpointCalled = false;
    public bool $initCalled = false;
    public bool $hookCalled = false;
    public bool $authenticateCalled = false;

    public function init($host): void {
        $this->initCalled = true;
    }

    public function about(): array {
        return [1.0, 'test fixture', '', false];
    }

    public function api_version(): int {
        return PluginHost::API_VERSION;
    }

    #[\BackendMethod]
    public function backendAction(): void {
        $this->backendActionCalled = true;
        print 'BACKEND_METHOD_MARKER';
    }

    #[\BackendMethod]
    public function annotatedMixedCase(): void {
        $this->mixedCaseCalled = true;
        print 'MIXED_CASE_MARKER';
    }

    /** reachable on the object, but intentionally not annotated */
    public function notAnEndpoint(): void {
        $this->notAnEndpointCalled = true;
        print 'NOT_AN_ENDPOINT_MARKER';
    }

    public function authenticate($login, $password, $service = '') {
        $this->authenticateCalled = true;
        return false;
    }

    public function hook_article_filter(...$args): mixed {
        $this->hookCalled = true;
        return null;
    }

    public function hook_house_keeping(): void {
        $this->hookCalled = true;
    }
}
