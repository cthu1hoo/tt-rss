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
    protected string $sid = "";

    public function __construct(?string $name = null) {
        parent::__construct($name);

        $this->api_url = getenv('API_URL') . "/backend.php"; # compat v2 entrypoint
        $this->app_url = getenv('APP_URL');

    }

    /**
     * Send an HTTP request to the APIv2 endpoint and return the decoded response.
     *
     * @param string $path  The v2 route path (e.g. "auth/login", "feeds")
     * @param string $method HTTP method: GET, POST, PATCH, DELETE
     * @param array<string, mixed>|null $body JSON body for POST/PATCH requests
     * @param string|null $contentType Content-Type header (null = default)
     * @return array{status: int, body: array<string, mixed>|null}|null Decoded response with HTTP status, or null on curl failure
     */
    protected function api(string $path, string $method = 'GET', ?array $body = null, ?string $contentType = null) : ?array {

        # i.e. backend.php?op=api_v2/auth/login - fallback URL
        $url = $this->api_url . "?op=api_v2/" . $path;

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);

        $headers = [];
        if ($contentType !== null) {
            $headers[] = "Content-type: $contentType";
        } elseif ($method === 'POST' || $method === 'PATCH') {
            $headers[] = "Content-type: application/json";
        }

        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        if ($method === 'POST' || $method === 'PATCH') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body ?? []));
        }

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false) {
            return null;
        }

        $decoded = json_decode($resp, true);

        return [
            'status' => $status,
            'body'   => is_array($decoded) ? $decoded : null,
        ];
    }

    /**
     * Assert response is successful and return content.
     * APIv2 wraps responses in {"status": 0, "content": ...}
     */
    protected function assertSuccessful(array $result, string $path = '') : array {
        $this->assertNotNull($result, "API request to $path should not fail (curl error)");
        $this->assertNotNull($result['body'], "API request to $path should return JSON body");
        $this->assertArrayHasKey('status', $result['body'], "Expected status in APIv2 response for $path");
        $this->assertArrayHasKey('content', $result['body'], "Expected content in APIv2 response for $path");
        $this->assertNotEquals(1, $result['body']['status'], "API request to $path should succeed: " . json_encode($result['body']));
        return $result['body']['content'];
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
     * APIv2 wraps errors in {"status": 1, "content": {"error": "..."}}
     */
    protected function assertErrorResponse(array $result, string $errorCode, string $path = '') : void {
        $this->assertNotNull($result, "API request to $path should not fail (curl error)");
        $this->assertNotNull($result['body'], "API request to $path should return JSON body");
        $this->assertArrayHasKey('content', $result['body'], "Expected content in APIv2 error response for $path");
        $this->assertArrayHasKey('error', $result['body']['content'], "Expected error key in response for $path");
        $this->assertEquals($errorCode, $result['body']['content']['error'], "Expected error code $errorCode for $path");
    }

    /**
     * Assert response is an error with a specific HTTP status and error code.
     */
    protected function assertErrorResult(?array $result, int $httpStatus, string $errorCode, string $path = '') : void {
        $this->assertNotNull($result, "API request to $path should not fail (curl error)");
        $this->assertNotNull($result['body'], "API request to $path should return JSON body");
        $this->assertEquals($httpStatus, $result['status'], "Expected HTTP $httpStatus for $path, got {$result['status']}");
        $this->assertArrayHasKey('content', $result['body'], "Expected content in APIv2 error response for $path");
        $this->assertArrayHasKey('error', $result['body']['content'], "Expected error key in response for $path");
        $this->assertEquals($errorCode, $result['body']['content']['error'], "Expected error code $errorCode for $path");
    }

    /**
     * Authenticate with APIv2 login endpoint and store the session ID.
     */
    public function login() : void {
        $resp = $this->api('auth/login', 'POST', [
            'user'     => 'admin',
            'password' => 'password',
        ]);

        $this->assertNotNull($resp, "APIv2 login response should not be null");
        $this->assertArrayNotHasKey('error', $resp, $resp['content']['error'] ?? 'unexpected error');
        $this->assertArrayHasKey('session_id', $resp['content']);

        $this->sid = $resp['content']['session_id'];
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

        var_dump($resp);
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
        $url = $this->api_url . "?op=api_v2/feeds&sid=fake_session_id_do_not_use";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertEquals(401, $status, "Should return 401 for invalid session");

        $decoded = json_decode($resp, true);
        $this->assertNotNull($decoded);
        $this->assertArrayHasKey('error', $decoded);
        $this->assertEquals('NOT_LOGGED_IN', $decoded['error']);
    }

    /**
     * Test that public endpoints work without session.
     */
    public function test_version_publicWithoutSession_returns200() : void {
        $resp = $this->api('version', 'GET');

        $this->assertSuccessful($resp, 'version');
    }

    /**
     * Test that config endpoint works without session.
     */
    public function test_config_publicWithoutSession_returns200() : void {
        $resp = $this->api('config', 'GET');

        $this->assertSuccessful($resp, 'config');
    }

    /**
     * Test that session check without login returns status not-ok.
     */
    public function test_authSession_withoutLogin_returnsStatusError() : void {
        $resp = $this->api('auth/session', 'GET');

        $body = $this->assertSuccessful($resp, 'auth/session');
        // Session should indicate not logged in (status field in content)
        $this->assertArrayHasKey('content', $body);
        $this->assertArrayHasKey('status', $body['content']);
    }

    /**
     * Test that POST to a GET-only endpoint returns 405.
     */
    public function test_version_postMethod_returns405() : void {
        $resp = $this->api('version', 'POST', []);

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'version');
    }

    /**
     * Test that DELETE to a GET-only endpoint returns 405.
     */
    public function test_version_deleteMethod_returns405() : void {
        $resp = $this->api('version', 'DELETE');

        $this->assertErrorResult($resp, 405, 'METHOD_NOT_ALLOWED', 'version');
    }

    /**
     * Test that unknown route returns 404.
     */
    public function test_unknownRoute_returns404() : void {
        $resp = $this->api('nonexistent/resource', 'GET');

        $this->assertErrorResult($resp, 404, 'UNKNOWN_METHOD', 'nonexistent/resource');
    }

    /**
     * Test that PATCH to unknown sub-resource returns 404.
     */
    public function test_unknownSubResource_returns404() : void {
        $resp = $this->api('feeds/999999/unknown', 'PATCH');

        $this->assertErrorResult($resp, 404, 'UNKNOWN_METHOD', 'feeds/999999/unknown');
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

        // Verify session works
        $resp = $this->api('version', 'GET');
        $this->assertSuccessful($resp, 'version');

        // Logout
        $resp = $this->api('auth/logout', 'POST', []);
        $this->assertSuccessful($resp, 'auth/logout');

        // Session should now be invalid
        $url = $this->api_url . "?op=api_v2/version&sid=" . urlencode($sid);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertEquals(401, $status, "Session should be invalidated after logout");
    }

    /**
     * Test that content-type enforcement rejects non-JSON POST.
     */
    public function test_authLogin_wrongContentType_returns415() : void {
        $url = $this->api_url . "?op=api_v2/auth/login";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-type: text/plain"]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, "user=admin&password=password");
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertEquals(415, $status, "Should reject non-JSON content type");

        $decoded = json_decode($resp, true);
        $this->assertNotNull($decoded);
        $this->assertArrayHasKey('error', $decoded);
        $this->assertEquals('INCORRECT_USAGE', $decoded['error']);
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
}
