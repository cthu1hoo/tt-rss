<?php
/** @group integration */

/**
 * Integration tests for APIv2 — RESTful HTTP endpoint.
 *
 * Uses curl to talk to the PHP dev server over HTTP, exercising the
 * RouterRegistry_Backend api_v2/* wildcard route.
 *
 * APIv2 endpoints are accessed via backend.php with the _v2 query parameter:
 *   POST http://localhost:<port>/backend.php?op=api_v2/auth/login
 *
 * HTTP method is carried by $_SERVER['REQUEST_METHOD'] (from the HTTP client).
 */
final class APIv2Test extends IntegrationTestCase {

    protected string $api_url = "";
    protected string $app_url = "";

    public function __construct(?string $name = null) {
        parent::__construct($name);

        $this->api_url = getenv('API_URL') . "/backend.php"; # compat v2 entrypoint
        $this->app_url = getenv('APP_URL');
    }

    protected function setUp(): void {
        $this->waitForApiReady();

        parent::setUp();
    }

    /**
     * Poll the API until it responds successfully, ensuring the PHP dev server
     * is ready before we start database operations.
     *
     * This prevents deadlocks where the test process holds DB locks while the
     * PHP dev server is still processing a request from a previous test.
     */
    protected function waitForApiReady() : void {
        if (empty($this->api_url)) {
            return;
        }

        $maxAttempts = 30;
        for ($i = 0; $i < $maxAttempts; $i++) {
            $ch = curl_init($this->api_url . '/?op=api_v2/auth/session');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT_MS, 500);
            $resp = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($status === 200) {
                return;
            }

            usleep(100000); // 100ms
        }

        $this->fail("PHP dev server did not become ready within " . ($maxAttempts * 100) . "ms");
    }

    /**
     * Send an HTTP request to the APIv2 endpoint and return the decoded response.
     *
     * @param string $path           The v2 route path (e.g. "auth/login", "feeds")
     * @param string $method         HTTP method: GET, POST, PATCH, DELETE
     * @param array<string, mixed>|null $body JSON body for POST/PATCH requests
     * @param string|null $sessionId Session ID header
     * @param array<string, string> $queryParams Additional query parameters
     * @return array{status: int, body: array<string, mixed>|null}|null Decoded response with HTTP status, or null on curl failure
     */
    protected function api(string $path, string $method = 'GET', ?array $body = null, ?string $sessionId = null, array $queryParams = []) : ?array {

        # i.e. backend.php?op=api_v2/auth/login - fallback URL
        $url = $this->api_url . "?op=api_v2/" . $path;

        if (!empty($queryParams)) {
            $url .= '&' . http_build_query($queryParams);
        }

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 600*1000); # large timeout because of xdebug
        $headers = ["Content-type: application/x-www-form-urlencoded"];
        if ($sessionId !== null) {
            $headers[] = "X-Session-ID: $sessionId";
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body !== null ? http_build_query($body) : '');

        $resp = curl_exec($ch);

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false) {
            return null;
        }

        $decoded = json_decode($resp, true);

        if (!$decoded) {
            print_r($resp);
        }

        return [
            'status' => $status,
            'body'   => is_array($decoded) ? $decoded : null,
        ];
    }

    /**
     * Assert response is successful and return content.
     * APIv2 wraps responses in {"success": true, "data": ..., "error": null}
     */
    protected function assertSuccessful(array $result, string $path = '') : array {
        $this->assertNotNull($result, "API request to $path should not fail (curl error)");
        $this->assertNotNull($result['body'], "API request to $path should return JSON body");
        $this->assertTrue($result['body']['success'], "API request to $path should succeed");
        $this->assertArrayHasKey('data', $result['body'], "Expected data in APIv2 response for $path");
        return $result['body']['data'];
    }

    /**
     * Assert response returns a specific HTTP status code.
     */
    protected function assertHttpStatus(?array $result, int $expected, string $path = '') : void {
        $this->assertNotNull($result, "API request to $path should not fail (curl error)");
        $this->assertNotNull($result['body'], "API request to $path should return JSON body");
        $this->assertEquals($expected, $result['status'], "Expected HTTP $expected for $path, got {$result['status']}");
    }

    /**
     * Assert response body contains a specific error code.
     * APIv2 wraps errors in {"success": false, "data": null, "error": {"code": "...", "message": "..."}}
     */
    protected function assertErrorResponse(array $result, string $errorCode, string $path = '') : void {
        $this->assertNotNull($result, "API request to $path should not fail (curl error)");
        $this->assertNotNull($result['body'], "API request to $path should return JSON body");
        $this->assertFalse($result['body']['success'], "API request to $path should not succeed");
        $this->assertArrayHasKey('error', $result['body'], "Expected error in APIv2 error response for $path");
        $this->assertArrayHasKey('code', $result['body']['error'], "Expected error.code in response for $path");
        $this->assertEquals($errorCode, $result['body']['error']['code'], "Expected error code $errorCode for $path");
    }

    /**
     * Assert response is an error with a specific HTTP status and error code.
     */
    protected function assertErrorResult(?array $result, int $httpStatus, string $errorCode, string $path = '') : void {
        $this->assertNotNull($result, "API request to $path should not fail (curl error)");
        $this->assertNotNull($result['body'], "API request to $path should return JSON body");
        $this->assertEquals($httpStatus, $result['status'], "Expected HTTP $httpStatus for $path, got {$result['status']}");
        $this->assertFalse($result['body']['success'], "API request to $path should not succeed");
        $this->assertArrayHasKey('error', $result['body'], "Expected error in APIv2 error response for $path");
        $this->assertArrayHasKey('code', $result['body']['error'], "Expected error.code in response for $path");
        $this->assertEquals($errorCode, $result['body']['error']['code'], "Expected error code $errorCode for $path");
    }

    /**
     * Authenticate with APIv2 login endpoint and return session ID.
     */
    public function login() : string {
        $resp = $this->api('auth/login', 'POST', [
            'user'     => 'admin',
            'password' => 'password',
        ]);

        $this->assertNotNull($resp, "APIv2 login response should not be null");
        $this->assertNotNull($resp['body'], "APIv2 login response should have body");
        $this->assertTrue($resp['body']['success'], $resp['body']['error']['code'] ?? 'unexpected error');
        $this->assertArrayHasKey('session_id', $resp['body']['data']);

        return $resp['body']['data']['session_id'];
    }

    // ─── Tests ─────────────────────────────────────────────────────────────

    /**
     * Test that APIv2 login succeeds and returns a session_id.
     */
    public function test_authLogin_returnsSessionId() : void {
        $resp = $this->api('auth/login', 'POST', [
            'user'     => 'admin',
            'password' => 'password',
        ]);

        $body = $this->assertSuccessful($resp, 'auth/login');
        $this->assertArrayHasKey('session_id', $body);
        $this->assertIsString($body['session_id']);
        $this->assertNotEmpty($body['session_id']);

        $this->assertArrayHasKey('api_level', $body);
        $this->assertIsInt($body['api_level']);
    }

    // ─── Security Tests ──────────────────────────────────────────────────

    /**
     * Test that login with wrong password returns 401.
     */
    public function test_authLogin_wrongPassword_returns401() : void {
        $resp = $this->api('auth/login', 'POST', [
            'user'     => 'admin',
            'password' => 'wrongpassword',
        ]);

        $this->assertErrorResult($resp, 401, 'LOGIN_ERROR', 'auth/login');

    }

    /**
     * Test that login with non-existent user returns 401.
     */
    public function test_authLogin_nonExistentUser_returns401() : void {
        $resp = $this->api('auth/login', 'POST', [
            'user'     => 'nonexistent_user_12345',
            'password' => 'anypassword',
        ]);

        $this->assertErrorResult($resp, 401, 'LOGIN_ERROR', 'auth/login');
    }

    /**
     * Test that login with missing credentials returns 401.
     */
    public function test_authLogin_missingCredentials_returns401() : void {
        $resp = $this->api('auth/login', 'POST', []);

        $this->assertErrorResult($resp, 401, 'LOGIN_ERROR', 'auth/login');
    }

    /**
     * Test that login with empty user returns 401.
     */
    public function test_authLogin_emptyUser_returns401() : void {
        $resp = $this->api('auth/login', 'POST', [
            'user'     => '',
            'password' => 'password',
        ]);

        $this->assertErrorResult($resp, 401, 'LOGIN_ERROR', 'auth/login');
    }

    /**
     * Test that protected endpoint without session returns 401.
     */
    public function test_feedsList_withoutSession_returns401() : void {
        $resp = $this->api('feeds', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'feeds');
    }

    /**
     * Test that protected endpoint with invalid session returns 401.
     */
    public function test_feedsList_withInvalidSession_returns401() : void {
        $url = $this->api_url . "?op=api_v2/feeds";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-Session-ID: fake_session_id_do_not_use"]);

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertEquals(401, $status, "Should return 401 for invalid session");

        $decoded = json_decode($resp, true);
        $this->assertNotNull($decoded);
        $this->assertArrayHasKey('error', $decoded);
        $this->assertEquals('NOT_LOGGED_IN', $decoded['error']['code']);
    }

    /**
     * Test that version endpoint requires authentication.
     */
    public function test_version_requiresAuth_returns401() : void {
        $resp = $this->api('version', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'version');
    }

    /**
     * Test that config endpoint requires authentication.
     */
    public function test_config_requiresAuth_returns401() : void {
        $resp = $this->api('config', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'config');
    }

    /**
     * Test that session check without login returns error status.
     * auth/session is a public endpoint — returns 200 with status=1 in content.
     */
    public function test_authSession_withoutLogin_returnsStatusError() : void {
        $resp = $this->api('auth/session', 'GET');

        $body = $this->assertSuccessful($resp, 'auth/session');

        $this->assertFalse($body['status'], 'Session should indicate not logged in');
    }

    /**
     * Test that POST to version without session returns 401.
     */
    public function test_version_postMethod_requiresAuth_returns401() : void {
        $resp = $this->api('version', 'POST', []);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'version');
    }

    /**
     * Test that DELETE to version without session returns 401.
     */
    public function test_version_deleteMethod_requiresAuth_returns401() : void {
        $resp = $this->api('version', 'DELETE');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'version');
    }

    /**
     * Test that unknown route without session returns 401.
     */
    public function test_unknownRoute_requiresAuth_returns401() : void {
        $resp = $this->api('nonexistent/resource', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'nonexistent/resource');
    }

    /**
     * Test that PATCH to unknown sub-resource resolves to feedUpdateProperties
     * which returns 404 for non-existent feeds.
     */
    public function test_unknownSubResource_doesNotFallThrough() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/999999/unknown', 'PATCH', null, $sid);

        // Resolves to feedUpdateProperties, which returns 404 for non-existent feeds
        $this->assertEquals(404, $resp['status']);
    }

    /**
     * Test that login with valid credentials works, then logout invalidates session.
     */
    public function test_loginThenLogout_invalidatesSession() : void {
        // Login
        $resp = $this->api('auth/login', 'POST', [
            'user'     => 'admin',
            'password' => 'password',
        ]);

        $loginBody = $this->assertSuccessful($resp, 'auth/login');
        $sid = $loginBody['session_id'];

        // Logout (needs Session-ID header since auth/logout is not #[PublicAPI])
        $resp = $this->api('auth/logout', 'POST', null, $sid);
        $this->assertSuccessful($resp, 'auth/logout');

        // Session should now be invalid on a protected endpoint
        $resp = $this->api('feeds', 'POST', null, $sid);

        $this->assertEquals(401, $resp['status'], "Session should be invalidated after logout");
    }

    /**
     * Test that login with valid credentials returns correct api_level.
     */
    public function test_authLogin_returnsCorrectApiLevel() : void {
        $resp = $this->api('auth/login', 'POST', [
            'user'     => 'admin',
            'password' => 'password',
        ]);

        $body = $this->assertSuccessful($resp, 'auth/login');

        $this->assertEquals(API::API_LEVEL, $body['api_level']);
    }

    /**
     * Test that the `_method` query parameter does not override the HTTP method.
     *
     * APIv2 is #[CsrfIgnored] and authenticates with the X-Session-ID header, so a query
     * string method override only widens the attack surface.
     */
    public function test_authLogin_methodOverrideQueryParameter_returns405() : void {
        $resp = $this->api('auth/login', 'GET', null, null, [
            '_method'  => 'POST',
            'user'     => 'admin',
            'password' => 'password',
        ]);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'auth/login');
    }

    // ─── Version Endpoint ──────────────────────────────────────────────

    /**
     * Test that GET /version returns the tt-rss version string.
     */
    public function test_version_returnsVersionString() : void {
        $sid = $this->login();

        $resp = $this->api('version', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'version');
        $this->assertArrayHasKey('version', $body);
        $this->assertIsString($body['version']);
        $this->assertNotEmpty($body['version']);
    }

    /**
     * Test that POST /version returns 405 Method Not Allowed.
     */
    public function test_version_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('version', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'version');
    }

    /**
     * Test that DELETE /version returns 405 Method Not Allowed.
     */
    public function test_version_deleteMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('version', 'DELETE', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'version');
    }

    // ─── Config Endpoint ───────────────────────────────────────────────

    /**
     * Test that GET /config returns configuration data.
     */
    public function test_config_returnsConfigData() : void {
        $sid = $this->login();

        $resp = $this->api('config', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'config');
        $this->assertArrayHasKey('custom_sort_types', $body);
        $this->assertArrayHasKey('icons_url', $body);
        $this->assertArrayHasKey('num_feeds', $body);
        $this->assertIsInt($body['num_feeds']);
        $this->assertGreaterThan(0, $body['num_feeds']);
    }

    /**
     * Test that POST /config returns 405 Method Not Allowed.
     */
    public function test_config_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('config', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'config');
    }

    // ─── Unread Endpoint ───────────────────────────────────────────────

    /**
     * Test that GET /unread returns global unread count.
     */
    public function test_unread_returnsGlobalUnreadCount() : void {
        $sid = $this->login();

        $resp = $this->api('unread', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'unread');
        $this->assertArrayHasKey('unread', $body);
        $this->assertIsInt($body['unread']);
        $this->assertGreaterThan(0, $body['unread']);
    }

    /**
     * Test that GET /unread&feed_id=N returns per-feed unread count.
     */
    public function test_unread_returnsPerFeedUnreadCount() : void {
        $sid = $this->login();

        // Feed 1 (Hacker News) has 2 unread articles (ids 1, 2)
        $url = $this->api_url . "?op=api_v2/unread&feed_id=1";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-Session-ID: $sid"]);

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertEquals(200, $status);

        $decoded = json_decode($resp, true);
        $this->assertNotNull($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertArrayHasKey('unread', $decoded['data']);
        $this->assertIsInt($decoded['data']['unread']);
        $this->assertEquals(2, $decoded['data']['unread']);
    }

    /**
     * Test that GET /unread with is_cat=true returns category-level unread count.
     */
    public function test_unread_withIsCat_returnsCategoryUnreadCount() : void {
        $sid = $this->login();

        // Category 1 (Technology) contains feeds 1,2,3 → unread = 2+3+1 = 6
        $url = $this->api_url . "?op=api_v2/unread&feed_id=1&is_cat=true";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-Session-ID: $sid"]);

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertEquals(200, $status);

        $decoded = json_decode($resp, true);
        $this->assertNotNull($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertArrayHasKey('unread', $decoded['data']);
        $this->assertIsInt($decoded['data']['unread']);
        $this->assertEquals(6, $decoded['data']['unread']);
    }

    /**
     * Test that POST /unread returns 405 Method Not Allowed.
     */
    public function test_unread_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('unread', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'unread');
    }

    // ─── Counters Endpoint ─────────────────────────────────────────────

    /**
     * Test that GET /counters returns counters data.
     */
    public function test_counters_returnsCountersData() : void {
        $sid = $this->login();

        $resp = $this->api('counters', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'counters');
        $this->assertIsArray($body);
        // Counters::get_all() returns an array of objects with 'id', 'counter', etc.
        $this->assertNotEmpty($body);
        // Check for global unread entry
        $foundGlobal = false;
        $foundFeed = false;
        foreach ($body as $item) {
            if ($item['id'] === 'global-unread') {
                $foundGlobal = true;
            }
            if ($item['id'] === 1) {
                $foundFeed = true;
            }
        }
        $this->assertTrue($foundGlobal, 'Counters should include global-unread');
        $this->assertTrue($foundFeed, 'Counters should include feed 1');
    }

    /**
     * Test that POST /counters returns 405 Method Not Allowed.
     */
    public function test_counters_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('counters', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'counters');
    }

    // ─── Feed Tree Endpoint ────────────────────────────────────────────

    /**
     * Test that GET /feed-tree returns the feed tree structure.
     */
    public function test_feedTree_returnsFeedTree() : void {
        $sid = $this->login();

        $resp = $this->api('feed-tree', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'feed-tree');
        $this->assertArrayHasKey('categories', $body);
        $this->assertIsArray($body['categories']);
    }

    /**
     * Test that GET /feed-tree&include_empty=true includes empty categories.
     */
    public function test_feedTree_includeEmpty_returnsEmptyCategories() : void {
        $sid = $this->login();

        $url = $this->api_url . "?op=api_v2/feed-tree&include_empty=true";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-Session-ID: $sid"]);

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertEquals(200, $status);

        $decoded = json_decode($resp, true);

        $this->assertNotNull($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertArrayHasKey('categories', $decoded['data']);
        $this->assertIsArray($decoded['data']['categories']);
    }

    /**
     * Test that POST /feed-tree returns 405 Method Not Allowed.
     */
    public function test_feedTree_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('feed-tree', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'feed-tree');
    }

    // ─── Preferences Endpoint ──────────────────────────────────────────

    /**
     * Test that GET /preferences/{id} returns the preference value.
     */
    public function test_preferences_returnsPreferenceValue() : void {
        $sid = $this->login();

        $resp = $this->api('preferences/FRESH_ARTICLE_MAX_AGE', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'preferences/FRESH_ARTICLE_MAX_AGE');
        $this->assertArrayHasKey('value', $body);
        $this->assertIsInt($body['value']);
        $this->assertEquals(999999, $body['value']);
    }

    /**
     * Test that GET /preferences/{id} returns null for non-existent preference.
     */
    public function test_preferences_nonExistent_returnsNullValue() : void {
        $sid = $this->login();

        $resp = $this->api('preferences/NON_EXISTENT_PREF', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'preferences/NON_EXISTENT_PREF');
        $this->assertArrayHasKey('value', $body);
        $this->assertNull($body['value']);
    }

    /**
     * Test that POST /preferences/{id} returns 405 Method Not Allowed.
     */
    public function test_preferences_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('preferences/FRESH_ARTICLE_MAX_AGE', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'preferences/FRESH_ARTICLE_MAX_AGE');
    }

    /**
     * Test that GET /preferences without {id} returns 404
     */
    public function test_preferences_withoutId_returns404() : void {
        $sid = $this->login();

        $resp = $this->api('preferences', 'GET', null, $sid);

        $this->assertErrorResult($resp, 404, 'NOT_FOUND', 'preferences');
    }

    // ─── Labels Endpoint ─────────────────────────────────────────────────

    /**
     * Test that GET /labels returns all labels for the user.
     */
    public function test_labels_returnsAllLabels() : void {
        $sid = $this->login();

        $resp = $this->api('labels', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'labels');
        $this->assertIsArray($body);
        $this->assertNotEmpty($body);
        // Seed data: test-label-1, test-label-2
        $this->assertCount(2, $body);
    }

    /**
     * Test that GET /labels returns labels with correct structure.
     */
    public function test_labels_returnsCorrectStructure() : void {
        $sid = $this->login();

        $resp = $this->api('labels', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'labels');
        $this->assertArrayHasKey('id', $body[0]);
        $this->assertArrayHasKey('caption', $body[0]);
        $this->assertArrayHasKey('fg_color', $body[0]);
        $this->assertArrayHasKey('bg_color', $body[0]);
        $this->assertArrayHasKey('checked', $body[0]);
    }

    /**
     * Test that GET /labels without article_id has all checked=false.
     */
    public function test_labels_withoutArticleId_allUnchecked() : void {
        $sid = $this->login();

        $resp = $this->api('labels', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'labels');
        foreach ($body as $label) {
            $this->assertFalse($label['checked'], "Label {$label['caption']} should be unchecked without article_id");
        }
    }

    /**
     * Test that GET /labels?article_id=N shows checked=true for assigned labels.
     */
    public function test_labels_withArticleId_showsCheckedLabels() : void {
        $sid = $this->login();

        $label_feed_id = Labels::label_to_feed_id(1);

        // First assign test-label-1 to article 1 via the API
        $assignResp = $this->api("labels/{$label_feed_id}/articles", 'POST', ['article_ids' => [1]], $sid);
        $assignBody = $this->assertSuccessful($assignResp, "labels/{$label_feed_id}/articles");

        $this->assertEquals(1, $assignBody['updated']);

        // Now check labels with article_id=1
        $resp = $this->api('labels', 'GET', null, $sid, ['article_id' => '1']);

        $body = $this->assertSuccessful($resp, 'labels');

        $label1Checked = false;
        $label2Checked = false;
        foreach ($body as $label) {
            if ((int) $label['id'] === -1026) {
                $this->assertTrue($label['checked'], 'test-label-1 should be checked for article 1');
                $label1Checked = true;
            }
            if ((int) $label['id'] === -1027) {
                $this->assertFalse($label['checked'], 'test-label-2 should be unchecked for article 1');
                $label2Checked = true;
            }
        }
        $this->assertTrue($label1Checked, 'Should find test-label-1');
        $this->assertTrue($label2Checked, 'Should find test-label-2');

        // Clean up: remove the label from article 1
        $this->api("labels/{$label_feed_id}/articles", 'DELETE', ['article_ids' => [1]], $sid);
    }

    /**
     * Test that GET /labels?article_id=N with nonexistent article returns all unchecked.
     */
    public function test_labels_withNonexistentArticleId_allUnchecked() : void {
        $sid = $this->login();

        $resp = $this->api('labels', 'GET', null, $sid, ['article_id' => '999999']);

        $body = $this->assertSuccessful($resp, 'labels');
        foreach ($body as $label) {
            $this->assertFalse($label['checked'], "Label {$label['caption']} should be unchecked for nonexistent article");
        }
    }

    /**
     * Test that POST /labels/{id}/articles assigns a label to an article.
     */
    public function test_labelAssign_assignsLabelToArticle() : void {
        $sid = $this->login();

        $label_feed_id = Labels::label_to_feed_id(1);

        $resp = $this->api("labels/{$label_feed_id}/articles", 'POST', ['article_ids' => [1]], $sid);

        $body = $this->assertSuccessful($resp, "labels/{$label_feed_id}/articles");
        $this->assertArrayHasKey('updated', $body);
        $this->assertEquals(1, $body['updated']);
    }

    /**
     * Test that POST /labels/{id}/articles assigns a label to multiple articles.
     */
    public function test_labelAssign_assignsToMultipleArticles() : void {
        $sid = $this->login();

        $label_feed_id = Labels::label_to_feed_id(1);

        $resp = $this->api("labels/{$label_feed_id}/articles", 'POST', ['article_ids' => [1, 2, 3]], $sid);

        $body = $this->assertSuccessful($resp, "labels/{$label_feed_id}/articles");
        $this->assertEquals(3, $body['updated']);

        // Clean up
        $this->api("labels/{$label_feed_id}/articles", 'DELETE', ['article_ids' => [1, 2, 3]], $sid);
    }

    /**
     * Test that POST /labels/{id}/articles with nonexistent label returns 0 updated.
     */
    public function test_labelAssign_nonexistentLabel_returns0Updated() : void {
        $sid = $this->login();

        $resp = $this->api('labels/999999/articles', 'POST', ['article_ids' => [1]], $sid);

        $body = $this->assertSuccessful($resp, 'labels/999999/articles');
        $this->assertEquals(0, $body['updated']);
    }

    /**
     * Test that POST /labels/{id}/articles returns 0 updated on duplicate assignment.
     */
    public function test_labelAssign_isDoneOnce() : void {
        $sid = $this->login();

        $label_feed_id = Labels::label_to_feed_id(1);

        // Assign twice
        $resp1 = $this->api("labels/{$label_feed_id}/articles", 'POST', ['article_ids' => [1]], $sid);
        $body1 = $this->assertSuccessful($resp1, "labels/{$label_feed_id}/articles");
        $this->assertEquals(1, $body1['updated']);

        $resp2 = $this->api("labels/{$label_feed_id}/articles", 'POST', ['article_ids' => [1]], $sid);
        $body2 = $this->assertSuccessful($resp2, "labels/{$label_feed_id}/articles");
        // Second call reports 0 updated (the label was already assigned)
        $this->assertEquals(0, $body2['updated']);

        // Clean up
        $this->api("labels/{$label_feed_id}/articles", 'DELETE', ['article_ids' => [1]], $sid);
    }

    /**
     * Test that DELETE /labels/{id}/articles removes a label from articles.
     */
    public function test_labelRemove_removesLabelFromArticle() : void {
        $sid = $this->login();

        $label_feed_id = Labels::label_to_feed_id(1);

        // First assign the label
        $this->api("labels/{$label_feed_id}/articles", 'POST', ['article_ids' => [1]], $sid);

        // Now remove it
        $resp = $this->api("labels/{$label_feed_id}/articles", 'DELETE', ['article_ids' => [1]], $sid);

        $body = $this->assertSuccessful($resp, "labels/{$label_feed_id}/articles");

        $this->assertEquals(1, $body['updated']);
    }

    /**
     * Test that DELETE /labels/{id}/articles removes a label from multiple articles.
     */
    public function test_labelRemove_removesFromMultipleArticles() : void {
        $sid = $this->login();

        $label_feed_id = Labels::label_to_feed_id(1);

        // Assign to multiple articles
        $this->api("labels/{$label_feed_id}/articles", 'POST', ['article_ids' => [1, 2, 3]], $sid);

        // Remove from all
        $resp = $this->api("labels/{$label_feed_id}/articles", 'DELETE', ['article_ids' => [1, 2, 3]], $sid);

        $body = $this->assertSuccessful($resp, "labels/{$label_feed_id}/articles");
        $this->assertEquals(3, $body['updated']);
    }

    /**
     * Test that DELETE /labels/{id}/articles with nonexistent label returns 0 updated.
     */
    public function test_labelRemove_nonexistentLabel_returns0Updated() : void {
        $sid = $this->login();

        $resp = $this->api('labels/999999/articles', 'DELETE', ['article_ids' => [1]], $sid);

        $body = $this->assertSuccessful($resp, 'labels/999999/articles');
        $this->assertEquals(0, $body['updated']);
    }

    /**
     * Test that DELETE /labels/{id}/articles on already-unlabeled article returns 0 updated.
     */
    public function test_labelRemove_alreadyUnlabeled_returns0Updated() : void {
        $sid = $this->login();

        $label_feed_id = Labels::label_to_feed_id(1);

        // Article 1 has no labels; removing should report 0
        $resp = $this->api("labels/{$label_feed_id}/articles", 'DELETE', ['article_ids' => [1]], $sid);

        $body = $this->assertSuccessful($resp, "labels/{$label_feed_id}/articles");
        $this->assertEquals(0, $body['updated']);
    }

    /**
     * Test that POST /labels returns 405 Method Not Allowed.
     */
    public function test_labels_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('labels', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'labels');
    }

    /**
     * Test that PATCH /labels returns 405 Method Not Allowed.
     */
    public function test_labels_patchMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('labels', 'PATCH', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'labels');
    }

    /**
     * Test that POST /labels/{id}/articles without session returns 401.
     */
    public function test_labelAssign_withoutSession_returns401() : void {

        $label_feed_id = Labels::label_to_feed_id(1);

        $resp = $this->api("labels/{$label_feed_id}/articles", 'POST', ['article_ids' => [1]]);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', "labels/{$label_feed_id}/articles");
    }

    /**
     * Test that DELETE /labels/{id}/articles without session returns 401.
     */
    public function test_labelRemove_withoutSession_returns401() : void {
         $label_feed_id = Labels::label_to_feed_id(1);

        $resp = $this->api("labels/{$label_feed_id}/articles", 'DELETE', ['article_ids' => [1]]);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', "labels/{$label_feed_id}/articles");
    }

    // ─── Feeds Endpoint ────────────────────────────────────────────────

    /**
     * Test that GET /feeds returns the list of feeds.
     */
    public function test_feedsList_returnsFeedList() : void {
        $sid = $this->login();

        $resp = $this->api('feeds', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'feeds');
        $this->assertIsArray($body);
        $this->assertNotEmpty($body);
        // Seed data has 4 feeds
        $this->assertCount(4, $body);
    }

    /**
     * Test that GET /feeds returns feeds with correct structure.
     */
    public function test_feedsList_returnsCorrectStructure() : void {
        $sid = $this->login();

        $resp = $this->api('feeds', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'feeds');
        $this->assertArrayHasKey('id', $body[0]);
        $this->assertArrayHasKey('title', $body[0]);
        $this->assertArrayHasKey('feed_url', $body[0]);
        $this->assertArrayHasKey('cat_id', $body[0]);
        $this->assertArrayHasKey('unread', $body[0]);
    }

    /**
     * Test that GET /feeds?cat_id=N filters by category.
     */
    public function test_feedsList_withCatId_filtersByCategory() : void {
        $sid = $this->login();

        $resp = $this->api('feeds', 'GET', null, $sid, ['cat_id' => '1']);

        $body = $this->assertSuccessful($resp, 'feeds');
        $this->assertIsArray($body);
        // Category 1 (Technology) has feeds 1, 2, 3
        $this->assertCount(3, $body);
        foreach ($body as $feed) {
            $this->assertEquals(1, $feed['cat_id']);
        }
    }

    /**
     * Test that GET /feeds?cat_id=N returns empty for non-existent category.
     */
    public function test_feedsList_withNonExistentCatId_returnsEmpty() : void {
        $sid = $this->login();

        $resp = $this->api('feeds', 'GET', null, $sid, ['cat_id' => '999']);

        $body = $this->assertSuccessful($resp, 'feeds');
        $this->assertIsArray($body);
        $this->assertEmpty($body);
    }

    /**
     * Test that GET /feeds?unread_only=true returns only feeds with unread articles.
     */
    public function test_feedsList_withUnreadOnly_filtersFeeds() : void {
        $sid = $this->login();

        $resp = $this->api('feeds', 'GET', null, $sid, ['unread_only' => 'true']);

        $body = $this->assertSuccessful($resp, 'feeds');
        $this->assertIsArray($body);
        // All 4 feeds have unread articles in seed data
        $this->assertGreaterThan(0, count($body));
        foreach ($body as $feed) {
            $this->assertGreaterThan(0, $feed['unread']);
        }
    }

    /**
     * Test that GET /feeds/{id} returns a single feed.
     */
    public function test_feedGet_returnsFeedDetails() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/1', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'feeds/1');
        $this->assertArrayHasKey('id', $body);
        $this->assertEquals(1, $body['id']);
        $this->assertArrayHasKey('title', $body);
        $this->assertEquals('Hacker News', $body['title']);
        $this->assertArrayHasKey('feed_url', $body);
        $this->assertArrayHasKey('cat_id', $body);
        $this->assertEquals(1, $body['cat_id']);
        $this->assertArrayHasKey('unread', $body);
        $this->assertIsInt($body['unread']);
        $this->assertEquals(2, $body['unread']);
    }

    /**
     * Test that GET /feeds/{id} returns 404 for non-existent feed.
     */
    public function test_feedGet_nonExistent_returns404() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/999999', 'GET', null, $sid);

        $this->assertErrorResult($resp, 404, 'NOT_FOUND', 'feeds/999999');
    }

    /**
     * Test that POST /feeds/{id}/update refreshes a feed.
     */
    public function test_feedRefresh_returnsOk() : void {
        $sid = $this->login();

        // subscribe to our test feed
        $feed_url = $this->app_url . "/tests_integration/feed.xml";

        $resp = $this->api('feeds', 'POST', ['feed_url' => $feed_url], $sid);

        $body = $this->assertSuccessful($resp);
        $feed_id = (int) $body['feed_id'];

        $this->assertGreaterThan(0, $feed_id, "returned feed_id must be greater than zero");

        // try to update it
        $resp = $this->api("feeds/{$feed_id}/update", 'POST', null, $sid);

        $body = $this->assertSuccessful($resp, "feeds/{$feed_id}/update");
    }

    /**
     * Test that GET /feeds/{id} returns 404 for non-existent feed.
     */
    public function test_feedRefresh_nonExistent_returns404() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/999999', 'GET', null, $sid);

        $this->assertErrorResult($resp, 404, 'NOT_FOUND', 'feeds/999999');
    }

    /**
     * Test that PATCH /feeds/{id} updates feed properties.
     */
    public function test_feedUpdateProperties_updatesTitle() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/1', 'PATCH', ['title' => 'Updated Title'], $sid);

        $body = $this->assertSuccessful($resp, 'feeds/1');

        // Verify the update persisted
        $resp = $this->api('feeds/1', 'GET', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds/1');
        $this->assertEquals('Updated Title', $body['title']);

        // Restore original title
        $this->api('feeds/1', 'PATCH', ['title' => 'Hacker News'], $sid);
    }

    /**
     * Test that PATCH /feeds/{id} updates update_interval.
     */
    public function test_feedUpdateProperties_updatesUpdateInterval() : void {
        $sid = $this->login();

        // Feed 1 has update_interval=30
        $resp = $this->api('feeds/1', 'GET', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds/1');
        $this->assertEquals(30, $body['update_interval']);

        // Update to 60
        $resp = $this->api('feeds/1', 'PATCH', ['update_interval' => 60], $sid);

        $body = $this->assertSuccessful($resp, 'feeds/1');

        // Verify the update persisted
        $resp = $this->api('feeds/1', 'GET', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds/1');
        $this->assertEquals(60, $body['update_interval']);

        // Restore original interval
        $this->api('feeds/1', 'PATCH', ['update_interval' => 30], $sid);
    }

    /**
     * Test that PATCH /feeds/{id} updates feed_url.
     */
    public function test_feedUpdateProperties_updatesFeedUrl() : void {
        $sid = $this->login();

        // Feed 1 has feed_url='https://hnrss.org/frontpage'
        $resp = $this->api('feeds/1', 'GET', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds/1');
        $this->assertEquals('https://hnrss.org/frontpage', $body['feed_url']);

        // Update the URL
        $resp = $this->api('feeds/1', 'PATCH', ['feed_url' => 'https://example.com/feed'], $sid);

        $body = $this->assertSuccessful($resp, 'feeds/1');

        // Verify the update persisted
        $resp = $this->api('feeds/1', 'GET', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds/1');
        $this->assertEquals('https://example.com/feed', $body['feed_url']);

        // Restore original URL
        $this->api('feeds/1', 'PATCH', ['feed_url' => 'https://hnrss.org/frontpage'], $sid);
    }

    /**
     * Test that PATCH /feeds/{id} refuses URLs the UI would refuse (C1).
     */
    public function test_feedUpdateProperties_invalidFeedUrl_returns400() : void
    {
        $sid = $this->login();

        $original = $this->assertSuccessful($this->api('feeds/1', 'GET', null, $sid), 'feeds/1')['feed_url'];

        foreach (['javascript:alert(1)', 'ftp://example.com/feed', 'not a url', ''] as $bad_url) {
            $resp = $this->api('feeds/1', 'PATCH', ['feed_url' => $bad_url], $sid);

            $this->assertErrorResult($resp, 400, 'INCORRECT_USAGE', "feeds/1 feed_url={$bad_url}");
        }

        // nothing was written
        $body = $this->assertSuccessful($this->api('feeds/1', 'GET', null, $sid), 'feeds/1');
        $this->assertEquals($original, $body['feed_url']);
    }

    /**
     * Test that a rejected feed_url does not stop the other fields of the same PATCH from
     * being reported as not applied.
     */
    public function test_feedUpdateProperties_invalidFeedUrl_leavesOtherFieldsUntouched() : void
    {
        $sid = $this->login();

        $before = $this->assertSuccessful($this->api('feeds/1', 'GET', null, $sid), 'feeds/1');

        $resp = $this->api('feeds/1', 'PATCH', ['feed_url' => 'javascript:alert(1)', 'title' => 'should not be saved'], $sid);
        $this->assertErrorResult($resp, 400, 'INCORRECT_USAGE', 'feeds/1');

        $body = $this->assertSuccessful($this->api('feeds/1', 'GET', null, $sid), 'feeds/1');
        $this->assertEquals($before['title'], $body['title'], 'title must not be saved when feed_url is rejected');
    }

    /**
     * Test that PATCH /feeds/{id} updates login.
     */
    public function test_feedUpdateProperties_updatesLogin() : void {
        $sid = $this->login();

        // Feed 1 has no login (null)
        $resp = $this->api('feeds/1', 'PATCH', ['login' => 'testuser'], $sid);

        $body = $this->assertSuccessful($resp, 'feeds/1');

        // Verify the update persisted
        $resp = $this->api('feeds/1', 'GET', null, $sid);

        $this->assertSuccessful($resp, 'feeds/1');

        // Restore: clear the login
        $this->api('feeds/1', 'PATCH', ['login' => ''], $sid);
    }

    /**
     * Test that PATCH /feeds/{id} updates password.
     */
    public function test_feedUpdateProperties_updatesPassword() : void {
        $sid = $this->login();

        // Feed 1 has no password (null)
        $resp = $this->api('feeds/1', 'PATCH', ['password' => 'testpass'], $sid);

        $body = $this->assertSuccessful($resp, 'feeds/1');

        // Restore: clear the password
        $this->api('feeds/1', 'PATCH', ['password' => ''], $sid);
    }

    /**
     * Test that PATCH /feeds/{id} updates category_id.
     */
    public function test_feedUpdateProperties_updatesCategoryId() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/1', 'PATCH', ['category_id' => 2], $sid);

        $body = $this->assertSuccessful($resp, 'feeds/1');

        // Verify the update persisted
        $resp = $this->api('feeds/1', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'feeds/1');
        $this->assertEquals(2, $body['cat_id']);

        // Restore original category
        $this->api('feeds/1', 'PATCH', ['category_id' => 1], $sid);
    }

    /**
     * Test that PATCH /feeds/{id} with non-existent feed returns 404.
     */
    public function test_feedUpdateProperties_nonExistent_returns404() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/999999', 'PATCH', ['title' => 'Nope'], $sid);

        $this->assertErrorResult($resp, 404, 'NOT_FOUND', 'feeds/999999');
    }

    /**
     * Test that PATCH /feeds/{id}/catchup marks articles as read.
     */
    public function test_feedCatchup_marksArticlesAsRead() : void {
        $sid = $this->login();

        // Feed 1 has 2 unread articles
        $resp = $this->api('unread', 'GET', null, $sid, ['feed_id' => '1']);
        $body = $this->assertSuccessful($resp, 'unread');
        $this->assertEquals(2, $body['unread']);

        // Catchup feed 1
        $resp = $this->api('feeds/1/catchup', 'PATCH', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds/1/catchup');

        // Verify unread count is now 0
        $resp = $this->api('unread', 'GET', null, $sid, ['feed_id' => '1']);
        $body = $this->assertSuccessful($resp, 'unread');
        $this->assertEquals(0, $body['unread']);
    }

    /**
     * Test that PATCH /feeds/{id}/catchup with mode=1day catches only articles older than 1 day.
     *
     * This test is date-independent: it inserts a fresh article (just now) that should
     * NOT be caught up by mode=1day, proving the mode threshold is actually exercised.
     */
    public function test_feedCatchup_mode1day_catchesRecentOnly() : void {
        $sid = $this->login();

        $pdo = Db::pdo();

        // Insert a fresh article with date_entered = NOW (should NOT be caught by mode=1day)
        $now = $pdo->quote(date('Y-m-d H:i:s'));
        $nowGuid = $pdo->quote('tag:test.local,2026:fresh-article');
        $nowLink = $pdo->quote('https://example.com/fresh');
        $nowContent = $pdo->quote('<p>Fresh article content</p>');
        $nowHash = $pdo->quote('SHA1:freshhash000000000000000000000000');

        $pdo->exec(
            "INSERT INTO ttrss_entries " .
            "(id, title, guid, link, updated, content, content_hash, date_entered, date_updated) " .
            "VALUES (100, 'Fresh article', {$nowGuid}, {$nowLink}, {$now}, {$nowContent}, {$nowHash}, {$now}, {$now})"
        );

        // Insert user_entries making it unread
        $nowUuid = $pdo->quote('uuid-fresh-001');
        $pdo->exec(
            "INSERT INTO ttrss_user_entries " .
            "(ref_id, uuid, feed_id, owner_uid, unread, marked, published, tag_cache, label_cache) " .
            "VALUES (100, {$nowUuid}, 4, 1, true, false, false, '', '')"
        );

        // Verify the fresh article is unread
        $resp = $this->api('articles/100', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/100');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertTrue($article['unread'], 'Fresh article should be unread before catchup');

        // Catchup with mode=1day — should catch old articles but NOT the fresh one
        $resp = $this->api('feeds/4/catchup', 'PATCH', ['mode' => '1day'], $sid);
        $body = $this->assertSuccessful($resp, 'feeds/4/catchup');

        // The fresh article should still be unread (it's within the 1-day threshold)
        $resp = $this->api('articles/100', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/100');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertTrue($article['unread'], 'mode=1day should NOT catch fresh articles');

        // Clean up: remove the test article
        $pdo->exec("DELETE FROM ttrss_user_entries WHERE ref_id = 100");
        $pdo->exec("DELETE FROM ttrss_entries WHERE id = 100");
    }

    /**
     * Test that PATCH /feeds/{id}/catchup with search_query catches only matching articles.
     */
    public function test_feedCatchup_withSearchQuery_catchesOnlyMatching() : void {
        $sid = $this->login();

        // Feed 1 has 2 unread articles: 1 ("distributed task queue") and 2 ("PostgreSQL 18")
        $resp = $this->api('unread', 'GET', null, $sid, ['feed_id' => '1']);
        $body = $this->assertSuccessful($resp, 'unread');
        $this->assertEquals(2, $body['unread']);

        # print_r($this->api('articles', 'GET', null, $sid, ['feed_id' => '1']));

        // Catchup only articles matching 'PostgreSQL' — should catch article 2 only
        $resp = $this->api('feeds/1/catchup', 'PATCH', ['search_query' => 'PostgreSQL',
            'search_lang' => 'English'], $sid);
        $body = $this->assertSuccessful($resp, 'feeds/1/catchup');

        $this->assertEquals(1, $body['updated'], 'Only one PostgreSQL article should be caught up');

        // Article 1 should still be unread (didn't match 'PostgreSQL')
        $resp = $this->api('unread', 'GET', null, $sid, ['feed_id' => '1']);
        $body = $this->assertSuccessful($resp, 'unread');
        $this->assertEquals(1, $body['unread'], 'Only one PostgreSQL article should be caught up');

        // Clean up: catch up the remaining article
        $this->api('feeds/1/catchup', 'PATCH', null, $sid);
    }

    /**
     * Test that DELETE /feeds/{id} deletes a feed.
     */
    public function test_feedDelete_deletesFeed() : void {
        $sid = $this->login();

        // Seed data has 4 feeds; after deletion should have 3
        $resp = $this->api('feeds', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'feeds');
        $this->assertCount(4, $body);

        // Delete feed 4
        $resp = $this->api('feeds/4', 'DELETE', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds/4');

        // Verify deletion
        $resp = $this->api('feeds', 'GET', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds');
        $this->assertCount(3, $body);
    }

    /**
     * Test that DELETE /feeds/{id} returns 400 for non-existent feed.
     */
    public function test_feedDelete_nonExistent_returns400() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/999999', 'DELETE', null, $sid);

        $this->assertErrorResult($resp, 400, 'OPERATION_FAILED', 'feeds/999999');
    }

    /**
     * Test that GET /feeds/{id} without session returns 401.
     */
    public function test_feedGet_withoutSession_returns401() : void {
        $resp = $this->api('feeds/1', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'feeds/1');
    }

    /**
     * Test that PATCH /feeds/{id} without session returns 401.
     */
    public function test_feedUpdateProperties_withoutSession_returns401() : void {
        $resp = $this->api('feeds/1', 'PATCH', ['title' => 'Hacked']);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'feeds/1');
    }

    /**
     * Test that DELETE /feeds/{id} without session returns 401.
     */
    public function test_feedDelete_withoutSession_returns401() : void {
        $resp = $this->api('feeds/1', 'DELETE');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'feeds/1');
    }

    /**
     * Test that POST /feeds without session returns 401.
     */
    public function test_feedsCreate_withoutSession_returns401() : void {
        $resp = $this->api('feeds', 'POST', ['feed_url' => 'http://example.com/feed']);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'feeds');
    }

    /**
     * Test that PATCH /feeds/{id}/catchup with is_cat=true catches up an entire category.
     */
    public function test_feedCatchup_withIsCat_catchesUpCategory() : void {
        $sid = $this->login();

        // Category 1 (Technology) contains feeds 1,2,3 → 6 unread articles
        $resp = $this->api('unread', 'GET', null, $sid, ['feed_id' => '1', 'is_cat' => 'true']);
        $body = $this->assertSuccessful($resp, 'unread');
        $this->assertEquals(6, $body['unread'], 'Category 1 should have 6 unread articles');

        // Catchup the entire category
        $resp = $this->api('feeds/1/catchup', 'PATCH', ['is_cat' => 'true'], $sid);
        $body = $this->assertSuccessful($resp, 'feeds/1/catchup');
        $this->assertEquals(6, $body['updated'], 'All 6 articles in category should be caught up');

        // Verify unread count is now 0
        $resp = $this->api('unread', 'GET', null, $sid, ['feed_id' => '1', 'is_cat' => 'true']);
        $body = $this->assertSuccessful($resp, 'unread');
        $this->assertEquals(0, $body['unread'], 'Category 1 should have 0 unread articles after catchup');
    }

    /**
     * Test that POST /feeds/{id}/catchup returns 405 (only PATCH allowed).
     */
    public function test_feedCatchup_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/1/catchup', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'feeds/1/catchup');
    }

    /**
     * Test that DELETE /feeds/{id}/catchup returns 405.
     */
    public function test_feedCatchup_deleteMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('feeds/1/catchup', 'DELETE', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'feeds/1/catchup');
    }

    /**
     * Test that POST /feeds subscribes to a feed and returns a feed_id.
     */
    public function test_feedsCreate_subscribesToFeed() : void {
        $sid = $this->login();

        $feed_url = $this->app_url . "/tests_integration/feed.xml";

        $resp = $this->api('feeds', 'POST', ['feed_url' => $feed_url], $sid);

        $body = $this->assertSuccessful($resp);

        $this->assertArrayHasKey('feed_id', $body);
        $this->assertIsInt($body['feed_id']);
        $this->assertGreaterThan(0, $body['feed_id']);

        // Verify the feed appears in the feed list
        $resp = $this->api('feeds', 'GET', null, $sid);
        $body = $this->assertSuccessful($resp, 'feeds');
        $this->assertIsArray($body);
        $this->assertGreaterThan(4, count($body), 'Should have more than 4 feeds after subscription');
    }

    /**
     * Test that POST /feeds without feed_url returns 400.
     */
    public function test_feedsCreate_withoutFeedUrl_returns400() : void {
        $sid = $this->login();

        $resp = $this->api('feeds', 'POST', [], $sid);

        $this->assertErrorResult($resp, 400, 'INCORRECT_USAGE', 'feeds');
    }

    /**
     * Test that POST /feeds with empty feed_url returns 400.
     */
    public function test_feedsCreate_emptyFeedUrl_returns400() : void {
        $sid = $this->login();

        $resp = $this->api('feeds', 'POST', ['feed_url' => ''], $sid);

        $this->assertErrorResult($resp, 400, 'INCORRECT_USAGE', 'feeds');
    }

    // ─── Articles Endpoint ───────────────────────────────────────────────

    /**
     * Test that GET /articles returns a list of articles.
     */
    public function test_articlesList_returnsArticles() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertIsArray($body);
        $this->assertNotEmpty($body);
        // Seed data has 11 articles
        $this->assertCount(11, $body);
    }

    /**
     * Test that GET /articles returns articles with correct structure.
     */
    public function test_articlesList_returnsCorrectStructure() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertArrayHasKey('id', $body[0]);
        $this->assertArrayHasKey('guid', $body[0]);
        $this->assertArrayHasKey('title', $body[0]);
        $this->assertArrayHasKey('link', $body[0]);
        $this->assertArrayHasKey('feed_id', $body[0]);
        $this->assertArrayHasKey('unread', $body[0]);
        $this->assertArrayHasKey('marked', $body[0]);
        $this->assertArrayHasKey('published', $body[0]);
        $this->assertArrayHasKey('tags', $body[0]);
        $this->assertArrayHasKey('labels', $body[0]);
        $this->assertArrayHasKey('comments_count', $body[0]);
        $this->assertArrayHasKey('comments_link', $body[0]);
        $this->assertArrayHasKey('author', $body[0]);
        $this->assertArrayHasKey('score', $body[0]);
        $this->assertArrayHasKey('lang', $body[0]);
        $this->assertArrayHasKey('site_url', $body[0]);
        $this->assertArrayHasKey('feed_title', $body[0]);
    }

    /**
     * Test that GET /articles returns correct unread/marked/published flags.
     */
    public function test_articlesList_returnsCorrectFlags() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'articles');

        // Order is by date_entered DESC: 1, 2, 4, 7, 9, 3, 8, 5, 10, 6, 11
        // Article 1 (index 0): unread=true, marked=false, published=false
        $this->assertTrue($body[0]['unread']);
        $this->assertFalse($body[0]['marked']);
        $this->assertFalse($body[0]['published']);
        $this->assertEquals(1, $body[0]['id']);

        // Article 3 (index 5): unread=false, marked=true, published=true
        $this->assertEquals(3, $body[5]['id'], "Expected article 3 at index 5, got " . $body[5]['id']);
        $this->assertFalse($body[5]['unread']);
        $this->assertTrue($body[5]['marked']);
        $this->assertTrue($body[5]['published']);
    }

    /**
     * Test that GET /articles with feed_id filters by feed.
     */
    public function test_articlesList_withFeedId_filtersByFeed() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid, ['feed_id' => '1']);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertIsArray($body);
        // Feed 1 (Hacker News) has articles 1, 2, 3
        $this->assertCount(3, $body);
        foreach ($body as $article) {
            $this->assertEquals(1, $article['feed_id']);
        }
    }

    /**
     * Test that GET /articles with view_mode=unread returns only unread articles.
     */
    public function test_articlesList_withViewModeUnread_filtersUnread() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid, ['view_mode' => 'unread']);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertIsArray($body);
        foreach ($body as $article) {
            $this->assertTrue($article['unread'], "Article {$article['id']} should be unread");
        }
    }

    /**
     * Test that GET /articles with view_mode=marked returns only marked articles.
     */
    public function test_articlesList_withViewModeMarked_filtersMarked() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid, ['view_mode' => 'marked']);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertIsArray($body);
        foreach ($body as $article) {
            $this->assertTrue($article['marked'], "Article {$article['id']} should be marked");
        }
    }

    /**
     * Test that GET /articles with show_content includes full content.
     */
    public function test_articlesList_withShowContent_includesContent() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid, ['show_content' => 'true']);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertArrayHasKey('content', $body[0]);
        $this->assertIsString($body[0]['content']);
        $this->assertStringContainsString('<p>', $body[0]['content']);
    }

    /**
     * Test that GET /articles without show_content does not include content.
     */
    public function test_articlesList_withoutShowContent_excludesContent() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertArrayNotHasKey('content', $body[0], 'Content should not be included by default');
    }

    /**
     * Test that GET /articles with show_excerpt includes excerpt.
     */
    public function test_articlesList_withShowExcerpt_includesExcerpt() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid, ['show_excerpt' => 'true']);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertArrayHasKey('excerpt', $body[0]);
        $this->assertIsString($body[0]['excerpt']);
    }

    /**
     * Test that GET /articles with limit returns at most N articles.
     */
    public function test_articlesList_withLimit_respectsLimit() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'GET', null, $sid, ['limit' => '3']);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertCount(3, $body);
    }

    /**
     * Test that GET /articles with offset skips articles.
     */
    public function test_articlesList_withOffset_skipsArticles() : void {
        $sid = $this->login();

        $resp1 = $this->api('articles', 'GET', null, $sid, ['limit' => '3', 'offset' => '0']);
        $body1 = $this->assertSuccessful($resp1, 'articles');

        $resp2 = $this->api('articles', 'GET', null, $sid, ['limit' => '3', 'offset' => '3']);
        $body2 = $this->assertSuccessful($resp2, 'articles');

        // First 3 IDs should differ from IDs 4-6
        $ids1 = array_column($body1, 'id');
        $ids2 = array_column($body2, 'id');
        $this->assertNotEquals($ids1[0], $ids2[0]);
    }

    /**
     * Test that GET /articles/{id} returns a single article.
     */
    public function test_articleGet_returnsArticle() : void {
        $sid = $this->login();

        $resp = $this->api('articles/1', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'articles/1');
        $this->assertIsArray($body);
        // articleGet returns an array of articles
        $this->assertArrayHasKey('id', $body[0]);
        $this->assertEquals(1, (int) $body[0]['id']);
    }

    /**
     * Test that GET /articles/{id} returns article content by default.
     */
    public function test_articleGet_returnsContent() : void {
        $sid = $this->login();

        $resp = $this->api('articles/1', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'articles/1');
        $article = $body[0] ?? $body;
        $this->assertArrayHasKey('content', $article);
        $this->assertStringContainsString('distributed task queue', $article['content']);
    }

    /**
     * Test that GET /articles/{id} returns attachments for articles with enclosures.
     */
    public function test_articleGet_returnsAttachments() : void {
        $sid = $this->login();

        $resp = $this->api('articles/1', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'articles/1');
        $article = $body[0] ?? $body;
        $this->assertArrayHasKey('attachments', $article);
        $this->assertCount(2, $article['attachments']);
    }

    /**
     * Test that GET /articles/{id} returns empty attachments for articles without enclosures.
     */
    public function test_articleGet_noAttachmentsForCleanArticle() : void {
        $sid = $this->login();

        $resp = $this->api('articles/2', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'articles/2');
        $article = $body[0] ?? $body;
        $this->assertArrayHasKey('attachments', $article);
        $this->assertIsArray($article['attachments']);
        $this->assertEmpty($article['attachments']);
    }

    /**
     * Test that GET /articles/{id} with sanitize=false returns raw content.
     */
    public function test_articleGet_withSanitizeFalse_returnsRawContent() : void {
        $sid = $this->login();

        $resp = $this->api('articles/1', 'GET', null, $sid, ['sanitize' => 'false']);

        $body = $this->assertSuccessful($resp, 'articles/1');
        $article = $body[0] ?? $body;
        $this->assertArrayHasKey('content', $article);
    }

    /**
     * Test that PATCH /articles batch-updates marked flag.
     */
    public function test_articlesUpdate_marksArticles() : void {
        $sid = $this->login();

        // Articles 1 and 2 are unread
        $resp = $this->api('articles', 'PATCH', ['ids' => [1, 2], 'marked' => true], $sid);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertEquals(2, $body['updated']);

        // Verify the update persisted
        $resp = $this->api('articles/1', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/1');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertTrue($article['marked']);

        // Clean up
        $this->api('articles', 'PATCH', ['ids' => [1, 2], 'marked' => false], $sid);
    }

    /**
     * Test that PATCH /articles batch-updates unread flag.
     */
    public function test_articlesUpdate_marksUnread() : void {
        $sid = $this->login();

        // Article 3 is read
        $resp = $this->api('articles', 'PATCH', ['ids' => [3], 'unread' => true], $sid);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertEquals(1, $body['updated']);

        // Verify
        $resp = $this->api('articles/3', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/3');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertTrue($article['unread']);

        // Clean up
        $this->api('articles', 'PATCH', ['ids' => [3], 'unread' => false], $sid);
    }

    /**
     * Test that PATCH /articles batch-updates published flag.
     */
    public function test_articlesUpdate_marksPublished() : void {
        $sid = $this->login();

        // Article 1 is not published
        $resp = $this->api('articles', 'PATCH', ['ids' => [1], 'published' => true], $sid);

        $body = $this->assertSuccessful($resp, 'articles');
        $this->assertEquals(1, $body['updated']);

        // Verify
        $resp = $this->api('articles/1', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/1');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertTrue($article['published']);

        // Clean up
        $this->api('articles', 'PATCH', ['ids' => [1], 'published' => false], $sid);
    }

    /**
     * Test that PATCH /articles without ids returns error.
     */
    public function test_articlesUpdate_withoutIds_returnsError() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'PATCH', ['marked' => true], $sid);

        $this->assertErrorResult($resp, 400, 'INCORRECT_USAGE', 'articles');
    }

    /**
     * Test that PATCH /articles/{id}/unread toggles unread flag.
     */
    public function test_articleFlag_unread_togglesUnread() : void {
        $sid = $this->login();

        // Article 1 is unread, mark it as read
        $resp = $this->api('articles/1/unread', 'PATCH', ['value' => false], $sid);

        $body = $this->assertSuccessful($resp, 'articles/1/unread');
        $this->assertEquals(1, $body['updated']);

        // Verify
        $resp = $this->api('articles/1', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/1');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertFalse($article['unread']);

        // Clean up
        $this->api('articles/1/unread', 'PATCH', ['value' => true], $sid);
    }

    /**
     * Test that PATCH /articles/{id}/marked toggles marked flag.
     */
    public function test_articleFlag_marked_togglesMarked() : void {
        $sid = $this->login();

        // Article 1 is not marked
        $resp = $this->api('articles/1/marked', 'PATCH', ['value' => true], $sid);

        $body = $this->assertSuccessful($resp, 'articles/1/marked');
        $this->assertEquals(1, $body['updated']);

        // Verify
        $resp = $this->api('articles/1', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/1');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertTrue($article['marked']);

        // Clean up
        $this->api('articles/1/marked', 'PATCH', ['value' => false], $sid);
    }

    /**
     * Test that PATCH /articles/{id}/published toggles published flag.
     */
    public function test_articleFlag_published_togglesPublished() : void {
        $sid = $this->login();

        // Article 1 is not published
        $resp = $this->api('articles/1/published', 'PATCH', ['value' => true], $sid);

        $body = $this->assertSuccessful($resp, 'articles/1/published');
        $this->assertEquals(1, $body['updated']);

        // Verify
        $resp = $this->api('articles/1', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/1');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertTrue($article['published']);

        // Clean up
        $this->api('articles/1/published', 'PATCH', ['value' => false], $sid);
    }

    /**
     * Test that PATCH /articles/{id}/note sets article note.
     */
    public function test_articleNote_setsNote() : void {
        $sid = $this->login();

        $resp = $this->api('articles/1/note', 'PATCH', ['value' => 'Test note'], $sid);

        $body = $this->assertSuccessful($resp, 'articles/1/note');
        $this->assertEquals(1, $body['updated']);

        // Verify
        $resp = $this->api('articles/1', 'GET', null, $sid);

        $articleBody = $this->assertSuccessful($resp, 'articles/1');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertEquals('Test note', $article['note']);

        // Clean up
        $this->api('articles/1/note', 'PATCH', ['value' => ''], $sid);
    }

    /**
     * Test that PATCH /articles/{id}/score sets article score.
     */
    public function test_articleScore_setsScore() : void {
        $sid = $this->login();

        $resp = $this->api('articles/1/score', 'PATCH', ['value' => 42], $sid);

        $body = $this->assertSuccessful($resp, 'articles/1/score');
        $this->assertEquals(1, $body['updated']);

        // Verify
        $resp = $this->api('articles/1', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/1');
        $article = $articleBody[0] ?? $articleBody;
        $this->assertEquals(42, $article['score']);

        // Clean up
        $this->api('articles/1/score', 'PATCH', ['value' => 0], $sid);
    }

    /**
     * Test that PATCH /articles (batch) reports the total amount of affected rows
     * over all requested fields, not just the last field applied.
     */
    public function test_articlesUpdate_returnsTotalAcrossFields() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'PATCH', [
            'ids'    => [1, 2],
            'marked' => true,
            'note'   => 'batch note',
        ], $sid);

        $body = $this->assertSuccessful($resp, 'articles');

        // two articles, two fields => 4 affected rows
        $this->assertEquals(4, $body['updated'], 'updated should add up across requested fields');

        // Clean up
        $this->api('articles', 'PATCH', ['ids' => [1, 2], 'marked' => false, 'note' => ''], $sid);
    }

    /**
     * Test that PATCH /articles (batch) applies several fields in one request.
     */
    public function test_articlesUpdate_appliesAllRequestedFields() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'PATCH', [
            'ids'   => [1],
            'note'  => 'some note',
            'score' => 3,
        ], $sid);

        $this->assertSuccessful($resp, 'articles');

        $resp = $this->api('articles/1', 'GET', null, $sid);
        $articleBody = $this->assertSuccessful($resp, 'articles/1');
        $article = $articleBody[0] ?? $articleBody;

        $this->assertEquals('some note', $article['note']);
        $this->assertEquals(3, $article['score']);

        // Clean up
        $this->api('articles/1/note', 'PATCH', ['value' => ''], $sid);
        $this->api('articles/1/score', 'PATCH', ['value' => 0], $sid);
    }

    /**
     * Test that PATCH /articles/{id}/note without session returns 401.
     */
    public function test_articleNote_withoutSession_returns401() : void {
        $resp = $this->api('articles/1/note', 'PATCH', ['value' => 'Test']);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'articles/1/note');
    }

    /**
     * Test that PATCH /articles/{id}/score without session returns 401.
     */
    public function test_articleScore_withoutSession_returns401() : void {
        $resp = $this->api('articles/1/score', 'PATCH', ['value' => 10]);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'articles/1/score');
    }

    /**
     * Test that GET /articles without session returns 401.
     */
    public function test_articlesList_withoutSession_returns401() : void {
        $resp = $this->api('articles', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'articles');
    }

    /**
     * Test that GET /articles/{id} without session returns 401.
     */
    public function test_articleGet_withoutSession_returns401() : void {
        $resp = $this->api('articles/1', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'articles/1');
    }

    /**
     * Test that PATCH /articles without session returns 401.
     */
    public function test_articlesUpdate_withoutSession_returns401() : void {
        $resp = $this->api('articles', 'PATCH', ['ids' => [1], 'marked' => true]);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'articles');
    }

    /**
     * Test that GET /articles with invalid method returns 405.
     */
    public function test_articles_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'articles');
    }

    /**
     * Test that DELETE /articles returns 405.
     */
    public function test_articles_deleteMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('articles', 'DELETE', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'articles');
    }

    /**
     * Test that GET /articles/{id} without session returns 401.
     */
    public function test_articleFlag_withoutSession_returns401() : void {
        $resp = $this->api('articles/1/unread', 'PATCH', ['value' => false]);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'articles/1/unread');
    }

    // ─── Categories Endpoint ───────────────────────────────────────────

    /**
     * Test that GET /categories returns the list of categories.
     */
    public function test_categoriesList_returnsCategoryList() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'categories');
        $this->assertIsArray($body);
        $this->assertNotEmpty($body);
    }

    /**
     * Test that GET /categories returns categories with correct structure.
     */
    public function test_categoriesList_returnsCorrectStructure() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'categories');
        $this->assertArrayHasKey('id', $body[0]);
        $this->assertArrayHasKey('title', $body[0]);
        $this->assertArrayHasKey('unread', $body[0]);
        $this->assertArrayHasKey('order_id', $body[0]);
    }

    /**
     * Test that GET /categories?unread_only=true returns only categories with unread articles.
     */
    public function test_categoriesList_withUnreadOnly_filtersCategories() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'GET', null, $sid, ['unread_only' => 'true']);

        $body = $this->assertSuccessful($resp, 'categories');
        $this->assertIsArray($body);
        foreach ($body as $category) {
            $this->assertGreaterThan(0, $category['unread'], "Category {$category['title']} should have unread articles");
        }
    }

    /**
     * Test that GET /categories?include_empty=true includes empty categories.
     */
    public function test_categoriesList_includeEmpty_returnsEmptyCategories() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'GET', null, $sid, ['include_empty' => 'true']);

        $body = $this->assertSuccessful($resp, 'categories');
        $this->assertIsArray($body);
        // Should include at least as many categories as without include_empty
        $respNormal = $this->api('categories', 'GET', null, $sid);
        $bodyNormal = $this->assertSuccessful($respNormal, 'categories');
        $this->assertGreaterThanOrEqual(count($bodyNormal), count($body));
    }

    /**
     * Test that GET /categories/{id} returns a single category.
     */
    public function test_categoryGet_returnsCategoryDetails() : void {
        $sid = $this->login();

        $resp = $this->api('categories/1', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'categories/1');
        $this->assertArrayHasKey('id', $body);
        $this->assertEquals(1, (int) $body['id']);
        $this->assertArrayHasKey('title', $body);
        $this->assertArrayHasKey('unread', $body);
        $this->assertIsInt($body['unread']);
        $this->assertGreaterThan(0, $body['unread']);
        $this->assertArrayHasKey('order_id', $body);
        $this->assertIsInt($body['order_id']);
    }

    /**
     * Test that GET /categories/{id} returns 404 for non-existent category.
     */
    public function test_categoryGet_nonExistent_returns404() : void {
        $sid = $this->login();

        $resp = $this->api('categories/999999', 'GET', null, $sid);

        $this->assertErrorResult($resp, 404, 'NOT_FOUND', 'categories/999999');
    }

    /**
     * Test that GET /categories/0 returns 200 (in the DB it maps to feeds with cat_id NULL)
     */
    public function test_categoryGet_catId0_returnsDetails() : void {
        $sid = $this->login();

        // Move feed to Uncategorized
        $resp = $this->api('feeds/1', 'PATCH', ['category_id' => 0], $sid);
        $this->assertSuccessful($resp, 'feeds/1');

        $resp = $this->api('categories/0', 'GET', null, $sid);

        $body = $this->assertSuccessful($resp, 'categories/1');
        $this->assertArrayHasKey('id', $body);
        $this->assertEquals(0, (int) $body['id']);
        $this->assertArrayHasKey('title', $body);
        $this->assertArrayHasKey('unread', $body);
        $this->assertIsInt($body['unread']);
        $this->assertGreaterThan(0, $body['unread']);
        $this->assertArrayHasKey('order_id', $body);
        $this->assertIsInt($body['order_id']);

        // Restore original category
        $resp = $this->api('feeds/1', 'PATCH', ['category_id' => 1], $sid);
        $this->assertSuccessful($resp, 'feeds/1');
    }

    /**
     * Test that POST /categories creates a new category.
     */
    public function test_categoryCreate_createsCategory() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'POST', ['title' => 'Test Category API'], $sid);

        $body = $this->assertSuccessful($resp, 'categories');
        $this->assertArrayHasKey('id', $body);
        $newId = (int) $body['id'];
        $this->assertGreaterThan(0, $newId);

        // Verify the category was created
        $resp = $this->api("categories/{$newId}", 'GET', null, $sid);
        $catBody = $this->assertSuccessful($resp, "categories/{$newId}");
        $this->assertEquals('Test Category API', $catBody['title']);

        // Clean up: delete the created category
        $this->api("categories/{$newId}", 'DELETE', null, $sid);
    }

    /**
     * Test that POST /categories without title returns 400.
     */
    public function test_categoryCreate_withoutTitle_returns400() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'POST', [], $sid);

        $this->assertErrorResult($resp, 400, 'INCORRECT_USAGE', 'categories');
    }

    /**
     * Test that POST /categories with empty title returns 400.
     */
    public function test_categoryCreate_emptyTitle_returns400() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'POST', ['title' => ''], $sid);

        $this->assertErrorResult($resp, 400, 'INCORRECT_USAGE', 'categories');
    }

    /**
     * Test that PATCH /categories/{id} updates a category title.
     */
    public function test_categoryUpdate_updatesTitle() : void {
        $sid = $this->login();

        $resp = $this->api('categories/1', 'PATCH', ['title' => 'Updated Category Title'], $sid);

        $body = $this->assertSuccessful($resp, 'categories/1');

        // Verify the update persisted
        $resp = $this->api('categories/1', 'GET', null, $sid);
        $catBody = $this->assertSuccessful($resp, 'categories/1');
        $this->assertEquals('Updated Category Title', $catBody['title']);

        // Restore original title
        $this->api('categories/1', 'PATCH', ['title' => 'Technology'], $sid);
    }

    /**
     * Test that PATCH /categories/{id} with non-existent category returns 404.
     */
    public function test_categoryUpdate_nonExistent_returns404() : void {
        $sid = $this->login();

        $resp = $this->api('categories/999999', 'PATCH', ['title' => 'Nope'], $sid);

        $this->assertErrorResult($resp, 404, 'NOT_FOUND', 'categories/999999');
    }

    /**
     * Test that DELETE /categories/{id} deletes a category.
     */
    public function test_categoryDelete_deletesCategory() : void {
        $sid = $this->login();

        // Create a category to delete
        $createResp = $this->api('categories', 'POST', ['title' => 'To Be Deleted'], $sid);
        $createBody = $this->assertSuccessful($createResp, 'categories');
        $newId = (int) $createBody['id'];

        // Verify it exists
        $resp = $this->api("categories/{$newId}", 'GET', null, $sid);
        $this->assertEquals(200, $resp['status']);

        // Delete it
        $resp = $this->api("categories/{$newId}", 'DELETE', null, $sid);

        $body = $this->assertSuccessful($resp, "categories/{$newId}");

        // Verify it's gone
        $resp = $this->api("categories/{$newId}", 'GET', null, $sid);
        $this->assertErrorResult($resp, 404, 'NOT_FOUND', "categories/{$newId}");
    }

    /**
     * Test that DELETE /categories/{id} returns 404 for non-existent category.
     */
    public function test_categoryDelete_nonExistent_returns404() : void {
        $sid = $this->login();

        $resp = $this->api('categories/999999', 'DELETE', null, $sid);

        $this->assertErrorResult($resp, 404, 'NOT_FOUND', 'categories/999999');
    }

    /**
     * Test that DELETE /categories/{id} moves feeds to uncategorized.
     */
    public function test_categoryDelete_movesFeedsToUncategorized() : void {
        $sid = $this->login();

        // Find a category that has feeds (category 1 = Technology has feeds 1, 2, 3)
        $resp = $this->api('categories/1', 'GET', null, $sid);
        $catBody = $this->assertSuccessful($resp, 'categories/1');
        $this->assertArrayHasKey('unread', $catBody);
        // Category 1 has unread articles, so it definitely has feeds

        // Get feed count before deletion
        $resp = $this->api('feeds', 'GET', null, $sid, ['cat_id' => '1']);
        $body = $this->assertSuccessful($resp, 'feeds');
        $feedsInCat = count($body);
        $this->assertGreaterThan(0, $feedsInCat, 'Category 1 should have feeds');

        // Delete category 1
        $resp = $this->api('categories/1', 'DELETE', null, $sid);
        $body = $this->assertSuccessful($resp, 'categories/1');

        // Verify feeds moved to uncategorized (cat_id = 0)
        $resp = $this->api('feeds', 'GET', null, $sid, ['cat_id' => '0']);

        $body = $this->assertSuccessful($resp, 'feeds');
        foreach ($body as $feed) {
            $this->assertEquals(0, $feed['cat_id'], "Feed {$feed['id']} should have 0 cat_id after category deletion");
        }
    }

    /**
     * Test that GET /categories without session returns 401.
     */
    public function test_categoriesList_withoutSession_returns401() : void {
        $resp = $this->api('categories', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'categories');
    }

    /**
     * Test that GET /categories/{id} without session returns 401.
     */
    public function test_categoryGet_withoutSession_returns401() : void {
        $resp = $this->api('categories/1', 'GET');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'categories/1');
    }

    /**
     * Test that POST /categories without session returns 401.
     */
    public function test_categoryCreate_withoutSession_returns401() : void {
        $resp = $this->api('categories', 'POST', ['title' => 'Unauthorized'], $sid = null);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'categories');
    }

    /**
     * Test that PATCH /categories/{id} without session returns 401.
     */
    public function test_categoryUpdate_withoutSession_returns401() : void {
        $resp = $this->api('categories/1', 'PATCH', ['title' => 'Hacked']);

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'categories/1');
    }

    /**
     * Test that DELETE /categories/{id} without session returns 401.
     */
    public function test_categoryDelete_withoutSession_returns401() : void {
        $resp = $this->api('categories/1', 'DELETE');

        $this->assertErrorResult($resp, 401, 'NOT_LOGGED_IN', 'categories/1');
    }

    /**
     * Test that PATCH /categories (without id) returns 405.
     */
    public function test_categories_patchMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'PATCH', ['title' => 'Nope'], $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'categories');
    }

    /**
     * Test that DELETE /categories (without id) returns 405.
     */
    public function test_categories_deleteMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('categories', 'DELETE', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'categories');
    }

    /**
     * Test that DELETE /categories/{id} returns 405 for POST.
     */
    public function test_category_deleteMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('categories/1', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'categories/1');
    }

    /**
     * Test that POST /categories/{id} returns 405 (only GET/PATCH/DELETE are valid).
     */
    public function test_category_postMethod_returns405() : void {
        $sid = $this->login();

        $resp = $this->api('categories/1', 'POST', null, $sid);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'categories/1');
    }
}
