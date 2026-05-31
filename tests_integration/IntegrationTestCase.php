<?php
use PHPUnit\Framework\TestCase;

/**
 * Base class for API-based integration tests.
 *
 * Provides shared infrastructure: API URL configuration, HTTP request helper,
 * login/authentication, and common response assertions.
 */
abstract class IntegrationTestCase extends TestCase {
    protected string $api_url = "";
    protected string $app_url = "";
    protected string $sid = "";
    protected ?string $seedSqlPath = null;

    public function __construct(?string $name = null) {
        $this->api_url = getenv('API_URL');
        $this->app_url = getenv('APP_URL');

        $this->setUp();
        $this->login();

        parent::__construct($name);
    }

    /**
     * Reset the database to a clean state and re-seed with synthetic test data.
     * Called before each test method to ensure test isolation.
     */
    protected function setUp() : void {
        $this->seedDatabase();
    }

    /**
     * Execute seed.sql to re-populate the database with synthetic test data.
     */
    protected function seedDatabase() : void {
        $seedPath = $this->seedSqlPath ?? __DIR__ . "/seed.sql";

        if (!file_exists($seedPath)) {
            $this->fail("Seed file not found: $seedPath");
        }

        $seedSql = file_get_contents($seedPath);

        if ($seedSql === false) {
            $this->fail("Could not read seed file: $seedPath");
        }

        $pdo = Db::pdo();
        $pdo->exec($seedSql);
    }

    /**
     * Send an API request and return the decoded response.
     *
     * @param array<mixed> $payload
     * @return array<mixed>|null
     */
    protected function api(array $payload) : ?array {
        $ch = curl_init($this->api_url);

        $payload["sid"] = $this->sid;

        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-type: application/json"]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $resp = curl_exec($ch);

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($status != 200) {
            print("error: failed with HTTP status: $status");
            return null;
        }

        curl_close($ch);

        $resp_json = json_decode($resp, true);

        if (!$resp_json) {
            print_r($resp);
            return null;
        }

        if ($resp_json['status'] != 0) {
            print_r($resp_json);

            return null;
        }

        return $resp_json;
    }

    /**
     * Assert that a response has a valid content block without errors.
     *
     * @param array<mixed> $resp
     */
    protected function common_assertions(array $resp) : void {
        $this->assertArrayHasKey("content", $resp);
        $this->assertArrayNotHasKey("error", $resp['content'], $resp['content']['error'] ?? '');
    }

    /**
     * Authenticate with the API and store the session ID.
     */
    protected function login() : void {
        $resp = $this->api(["op" => "login", "user" => "test", "password" => "test"]);

        $this->common_assertions($resp);

        $this->assertArrayHasKey("session_id", $resp['content']);
        $this->sid = $resp['content']['session_id'];
    }

    protected function getSid() : string {
        return $this->sid;
    }
}
