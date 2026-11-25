<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests for the Response class.
 */
final class ResponseTest extends TestCase {

    // --- JSON responses ---

    public function test_json_basic(): void {
        $response = Response::json(['status' => 'ok', 'data' => [1, 2, 3]]);

        $this->assertEquals('application/json; charset=utf-8', $response->getHeaders()['Content-Type']);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertFalse($response->isSent());

        $decoded = json_decode($response->getContent(), true);
        $this->assertEquals(['status' => 'ok', 'data' => [1, 2, 3]], $decoded);
    }

    public function test_json_with_options(): void {
        $response = Response::json(['name' => 'test', 'value' => 123], JSON_PRETTY_PRINT);

        // Should contain newlines due to JSON_PRETTY_PRINT
        $this->assertStringContainsString("\n", $response->getContent());
    }

    public function test_json_with_http_status(): void {
        $response = Response::json(['error' => 'not found'], 0, 404);

        $this->assertEquals(404, $response->getStatusCode());
        $decoded = json_decode($response->getContent(), true);
        $this->assertEquals(['error' => 'not found'], $decoded);
    }

    // --- API responses (wrapping) ---

    public function test_api_wraps_status_and_content(): void {
        $response = Response::api(['items' => []], Response::STATUS_OK);

        $decoded = json_decode($response->getContent(), true);
        $this->assertEquals(0, $decoded['status']);
        $this->assertEquals(['items' => []], $decoded['content']);
        $this->assertArrayNotHasKey('seq', $decoded);
    }

    public function test_api_with_error_status(): void {
        $response = Response::api(['error' => 'not found'], Response::STATUS_ERR);

        $decoded = json_decode($response->getContent(), true);
        $this->assertEquals(1, $decoded['status']);
        $this->assertEquals(['error' => 'not found'], $decoded['content']);
    }

    public function test_api_http_status_and_json_options(): void {
        $response = Response::api(['error' => 'nope'], Response::STATUS_ERR, JSON_PRETTY_PRINT, 401);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertStringContainsString("\n", $response->getContent());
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
        $this->assertArrayNotHasKey('Content-Disposition', $response->getHeaders());
    }

    public function test_opml_filename_is_quoted(): void {
        $response = Response::opml('<opml></opml>', 'tt-rss_admin_2026-11-26.opml');

        $this->assertEquals('attachment; filename="tt-rss_admin_2026-11-26.opml"',
            $response->getHeaders()['Content-Disposition']);
    }

    /**
     * The export filename carries the user's display name, so it can contain anything.
     */
    public function test_opml_filename_cannot_break_out_of_the_header(): void {
        $response = Response::opml('<opml></opml>', 'evil"; x="y
X-Evil: yes');

        $disposition = $response->getHeaders()['Content-Disposition'];

        $this->assertStringNotContainsString("\r", $disposition);
        $this->assertStringNotContainsString("\n", $disposition);
        // the CR/LF are gone, so no second header can be smuggled in; only the quotes around
        // the value remain
        $this->assertEquals('attachment; filename="evil; x=yX-Evil: yes"', $disposition);
    }

    public function test_opml_non_ascii_filename_gets_a_utf8_parameter(): void {
        $response = Response::opml('<opml></opml>', 'tütt-rss.opml');

        $disposition = $response->getHeaders()['Content-Disposition'];

        $this->assertStringContainsString('filename="tütt-rss.opml"', $disposition);
        $this->assertStringContainsString("filename*=UTF-8''t%C3%BCtt-rss.opml", $disposition);
    }

    public function test_raw_filename_is_quoted(): void {
        $response = Response::raw('application/javascript', 'console.log("hi");', 'a b.js');

        $this->assertEquals('attachment; filename="a b.js"',
            $response->getHeaders()['Content-Disposition']);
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
        $response = Response::api(['items' => []], Response::STATUS_OK);

        $decoded = json_decode($response->getContent(), true);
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
            $this->markTestSkipped("Header tests won't work in CLI SAPI");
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
            $this->markTestSkipped("Header tests won't work in CLI SAPI");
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

    public function test_with_json_with_http_status(): void {
        $response = (new Response())->withJson(['items' => [1]], 0, 403);

        $this->assertEquals(403, $response->getStatusCode());
        $decoded = json_decode($response->getContent(), true);
        $this->assertEquals(['items' => [1]], $decoded);
    }

    // --- Static factory returns correct type ---

    public function test_all_factories_return_self(): void {
        $this->assertInstanceOf(Response::class, Response::json([]));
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
