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

    /** @var string Base URL for APIv2 backend requests */
    protected string $api_v2_url = "";

    public function __construct(?string $name = null) {
        parent::__construct($name);

        // APIv2 uses backend.php instead of api/index.php
        $api_url_raw = getenv('API_URL');
        $this->api_v2_url = preg_replace('#/api/index\.php$#', '/backend.php', $api_url_raw);
        // Use 127.0.0.1 to avoid IPv6 resolution issues
        $this->api_v2_url = preg_replace('#://localhost#', '://127.0.0.1', $this->api_v2_url);
    }

    /**
     * Send an HTTP request to the APIv2 endpoint and return the decoded response.
     *
     * @param string $path  The v2 route path (e.g. "auth/login", "feeds")
     * @param string $method HTTP method: GET, POST, PATCH, DELETE
     * @param array<string, mixed>|null $body JSON body for POST/PATCH requests
     * @return array<string, mixed>|null Decoded JSON response, or null on failure
     */
    protected function apiV2(string $path, string $method = 'GET', ?array $body = null) : ?array {
        $url = $this->api_v2_url . "?op=api_v2/" . $path;

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);

        if ($method === 'POST' || $method === 'PATCH') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body ?? []));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-type: application/json"]);
        }

        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status < 200 || $status >= 400) {
            print("apiV2 error: HTTP $status for $method $path\n");
            print("  Response: $resp\n");

            return null;
        }

        $decoded = json_decode($resp, true);

        print_r($decoded);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Authenticate with APIv2 login endpoint and store the session ID.
     */
    public function loginV2() : void {
        $resp = $this->apiV2('auth/login', 'POST', [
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
        $resp = $this->apiV2('auth/login', 'POST', [
            'user'     => 'admin',
            'password' => 'password',
        ]);

        $this->assertNotNull($resp, "APIv2 login response should not be null");
        $this->assertArrayNotHasKey('error', $resp, $resp['content']['error'] ?? 'unexpected error');
        $this->assertArrayHasKey('session_id', $resp['content']);
        $this->assertIsString($resp['content']['session_id']);
        $this->assertNotEmpty($resp['content']['session_id']);

        $this->assertArrayHasKey('api_level', $resp['content']);
        $this->assertIsInt($resp['content']['api_level']);
    }
}
