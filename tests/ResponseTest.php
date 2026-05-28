<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests for the Response class.
 */
final class ResponseTest extends TestCase {

	/**
	 * Capture header() and echo() calls.
	 *
	 * @return array{headers: array<string, string>, body: string, status_code: int}
	 */
	private function captureResponse(callable $callback): array {
		$headers = [];
		$body = '';
		$status_code = 200;

		// Override header()
		$original_header = function_exists('header') ? null : null;
		header_remove();

		ob_start();

		// Intercept header() calls
		$old_handler = set_error_handler(function ($errno, $errstr) use (&$headers, &$status_code) {
			// header() calls that succeed won't trigger errors
			return false; // Let default handler deal with it
		});

		// Use a custom header capture via stream
		// Simpler approach: just call the callback and check headers manually
		$result = $callback();

		// Get captured headers
		$headers = headers_list();
		$clean_headers = [];
		foreach ($headers as $h) {
			if (preg_match('/^([^\:]+):\s*(.+)$/', $h, $m)) {
				$clean_headers[$m[1]] = trim($m[2]);
			}
		}

		$output = ob_get_clean();

		restore_error_handler();

		return [
			'headers'   => $clean_headers,
			'body'      => $output,
			'status'    => $result ?? $status_code,
		];
	}

	// --- JSON responses ---

	public function test_json_basic(): void {
		$response = Response::json(['status' => 'ok', 'data' => [1, 2, 3]]);

		$this->assertEquals('application/json; charset=utf-8', $response->getHeaders()['Content-Type']);
		$this->assertEquals(200, $response->getStatusCode());
		$this->assertFalse($response->isSent());

		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals(['status' => 'ok', 'data' => [1, 2, 3]], $decoded);
	}

	public function test_json_with_seq(): void {
		$response = Response::json(['items' => []], Response::STATUS_OK, 42);

		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals(42, $decoded['seq']);
		$this->assertEquals(0, $decoded['status']);
		$this->assertEquals(['items' => []], $decoded['content']);
	}

	public function test_json_with_error_status_and_seq(): void {
		$response = Response::json(['error' => 'not found'], Response::STATUS_ERR, 1);

		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals(1, $decoded['status']);
		$this->assertEquals(['error' => 'not found'], $decoded['content']);
	}

	public function test_json_error_status_without_seq_returns_flat(): void {
		$response = Response::json(['error' => 'not found'], Response::STATUS_ERR);

		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals(['error' => 'not found'], $decoded);
	}

	public function test_json_with_options(): void {
		$response = Response::json(['name' => 'test', 'value' => 123], Response::STATUS_OK, null, JSON_PRETTY_PRINT);

		// Should contain newlines due to JSON_PRETTY_PRINT
		$this->assertStringContainsString("\n", $response->getContent());
	}

	// --- Error responses ---

	public function test_error_basic(): void {
		$response = Response::error('E_UNAUTHORIZED');

		$this->assertEquals('application/json; charset=utf-8', $response->getHeaders()['Content-Type']);
		$this->assertEquals(401, $response->getStatusCode());

		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals('E_UNAUTHORIZED', $decoded['error']['code']);
		$this->assertEquals([], $decoded['error']['params']);
	}

	public function test_error_with_params(): void {
		$response = Response::error('E_UNKNOWN_METHOD', ['info' => 'foo->bar']);

		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals('E_UNKNOWN_METHOD', $decoded['error']['code']);
		$this->assertEquals(['info' => 'foo->bar'], $decoded['error']['params']);
	}

	// --- Text responses ---

	public function test_text_basic(): void {
		$response = Response::text('Hello, World!');

		$this->assertEquals('text/plain; charset=utf-8', $response->getHeaders()['Content-Type']);
		$this->assertEquals('Hello, World!', $response->getContent());
		$this->assertEquals(200, $response->getStatusCode());
	}

	public function test_text_with_status_code(): void {
		$response = Response::text('Not Found', 404);

		$this->assertEquals(404, $response->getStatusCode());
	}

	// --- HTML responses ---

	public function test_html_basic(): void {
		$html = '<html><body>Hello</body></html>';
		$response = Response::html($html);

		$this->assertEquals('text/html; charset=utf-8', $response->getHeaders()['Content-Type']);
		$this->assertEquals($html, $response->getContent());
	}

	// --- XML responses ---

	public function test_xml_basic(): void {
		$xml = '<?xml version="1.0"?><root><item>1</item></root>';
		$response = Response::xml($xml);

		$this->assertEquals('text/xml; charset=utf-8', $response->getHeaders()['Content-Type']);
		$this->assertEquals($xml, $response->getContent());
	}

	// --- OPML responses ---

	public function test_opml_basic(): void {
		$xml = '<?xml version="1.0"?><opml></opml>';
		$response = Response::opml($xml);

		$this->assertEquals('application/xml+opml', $response->getHeaders()['Content-Type']);
		$this->assertEquals($xml, $response->getContent());
	}

	// --- Redirect responses ---

	public function test_redirect_basic(): void {
		$response = Response::redirect('/index.php');

		$this->assertEquals('/index.php', $response->getHeaders()['Location']);
		$this->assertEquals(302, $response->getStatusCode());
		$this->assertEquals('', $response->getContent());
	}

	public function test_redirect_with_301(): void {
		$response = Response::redirect('/new-location', 301);

		$this->assertEquals(301, $response->getStatusCode());
	}

	// --- Raw responses ---

	public function test_raw_basic(): void {
		$response = Response::raw('application/javascript', 'console.log("hi");');

		$this->assertEquals('application/javascript', $response->getHeaders()['Content-Type']);
		$this->assertEquals('console.log("hi");', $response->getContent());
	}

	// --- API responses ---

	public function test_api_basic(): void {
		$response = Response::api(['items' => []], Response::STATUS_OK, 1);

		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals(1, $decoded['seq']);
		$this->assertEquals(0, $decoded['status']);
		$this->assertEquals(['items' => []], $decoded['content']);
	}

	// --- send() behavior ---

	public function test_send_only_once(): void {
		$response = Response::json(['status' => 'ok']);

		// First send should work
		ob_start();
		$response->send();
		$output1 = ob_get_clean();

		$this->assertStringContainsString('"status":"ok"', $output1);

		// Second send should be a no-op
		ob_start();
		$response->send();
		$output2 = ob_get_clean();

		$this->assertEmpty($output2);
		$this->assertTrue($response->isSent());
	}

	public function test_send_sets_headers(): void {
		// This test only works in SAPI mode, skip in CLI
		if (PHP_SAPI === 'cli') {
			$this->markTestSkipped('Header tests require SAPI mode');
		}

		$response = Response::json(['status' => 'ok']);

		// Clear any existing headers
		header_remove();

		ob_start();
		$response->send();
		$output = ob_get_clean();

		$headers = headers_list();
		$json_header = array_filter($headers, fn($h) => str_starts_with($h, 'Content-Type:'));

		$this->assertCount(1, $json_header);
		$this->assertStringContainsString('application/json', $json_header[0]);
	}

	public function test_send_text(): void {
		$response = Response::text('plain text');

		header_remove();
		ob_start();
		$response->send();
		$output = ob_get_clean();

		$this->assertEquals('plain text', $output);
	}

	public function test_send_redirect(): void {
		// This test only works in SAPI mode, skip in CLI
		if (PHP_SAPI === 'cli') {
			$this->markTestSkipped('Header tests require SAPI mode');
		}

		$response = Response::redirect('/target');

		header_remove();
		ob_start();
		$response->send();
		ob_get_clean();

		$headers = headers_list();
		$location = array_filter($headers, fn($h) => str_starts_with($h, 'Location:'));

		$this->assertCount(1, $location);
		$this->assertStringContainsString('/target', $location[0]);
	}

	// --- withJson ---

	public function test_with_json_creates_clone(): void {
		$response1 = Response::json(['key' => 'old']);
		$response2 = $response1->withJson(['key' => 'new']);

		$this->assertNotSame($response1, $response2);
		$this->assertEquals('old', json_decode($response1->getContent(), true)['key']);
		$this->assertEquals('new', json_decode($response2->getContent(), true)['key']);
	}

	public function test_with_json_with_seq(): void {
		$response = (new Response())->withJson(['items' => [1]], Response::STATUS_OK, 99);

		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals(99, $decoded['seq']);
	}

	// --- Static factory returns correct type ---

	public function test_all_factories_return_self(): void {
		$this->assertInstanceOf(Response::class, Response::json([]));
		$this->assertInstanceOf(Response::class, Response::error('CODE'));
		$this->assertInstanceOf(Response::class, Response::text(''));
		$this->assertInstanceOf(Response::class, Response::html(''));
		$this->assertInstanceOf(Response::class, Response::xml(''));
		$this->assertInstanceOf(Response::class, Response::opml(''));
		$this->assertInstanceOf(Response::class, Response::redirect('/'));
		$this->assertInstanceOf(Response::class, Response::raw('', ''));
		$this->assertInstanceOf(Response::class, Response::api([]));
	}

	// --- Edge cases ---

	public function test_json_with_empty_array(): void {
		$response = Response::json([]);
		$this->assertEquals('[]', $response->getContent());
	}

	public function test_json_with_nested_array(): void {
		$data = [
			'user' => ['name' => 'test', 'roles' => ['admin', 'user']],
			'count' => 42,
		];
		$response = Response::json($data);
		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals($data, $decoded);
	}

	public function test_error_response_default_status_is_401(): void {
		$response = Response::error('SOME_ERROR');
		$this->assertEquals(401, $response->getStatusCode());
	}

	public function test_json_status_ok_default_is_0(): void {
		$response = Response::json(['data' => 'x']);
		$decoded = json_decode($response->getContent(), true);
		$this->assertArrayNotHasKey('status', $decoded);
		$this->assertArrayNotHasKey('seq', $decoded);
		$this->assertArrayNotHasKey('content', $decoded);
	}

	public function test_json_preserves_content_as_is_without_seq(): void {
		$content = ['key' => 'value', 'nested' => ['a' => 1]];
		$response = Response::json($content);
		$decoded = json_decode($response->getContent(), true);
		$this->assertEquals($content, $decoded);
	}
}
