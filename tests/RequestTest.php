<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests for the Request class parameter extraction abstraction.
 */
final class RequestTest extends TestCase {

    /** @var array<string, mixed> */
    private array $savedRequest;
    /** @var array<string, mixed> */
    private array $savedPost;
    /** @var array<string, mixed> */
    private array $savedGet;

    protected function setUp(): void {
        $this->savedRequest = $_REQUEST;
        $this->savedPost    = $_POST;
        $this->savedGet     = $_GET;
    }

    protected function tearDown(): void {
        $_REQUEST = $this->savedRequest;
        $_POST    = $this->savedPost;
        $_GET     = $this->savedGet;
    }

    // --- getString ---

    public function test_get_string_existing_key(): void {
        $_REQUEST['name'] = '  Hello World  ';
        $request = new Request();
        $this->assertEquals('Hello World', $request->getString('name'));
    }

    public function test_get_string_missing_key_returns_default(): void {
        $request = new Request();
        $this->assertEquals('', $request->getString('missing'));
        $this->assertEquals('fallback', $request->getString('missing', 'fallback'));
    }

    public function test_get_string_from_post(): void {
        $_POST['login'] = 'admin';
        $request = new Request();
        $this->assertEquals('admin', $request->fromPost()->getString('login'));
    }

    public function test_get_string_from_get(): void {
        $_GET['q'] = 'search term';
        $request = new Request();
        $this->assertEquals('search term', $request->fromGet()->getString('q'));
    }

    public function test_get_string_does_not_leak_between_sources(): void {
        $_REQUEST['key'] = 'request_value';
        $_POST['key']    = 'post_value';
        $_GET['key']     = 'get_value';

        $request = new Request();
        $this->assertEquals('request_value', $request->getString('key'));
        $this->assertEquals('post_value', $request->fromPost()->getString('key'));
        $this->assertEquals('get_value', $request->fromGet()->getString('key'));
    }

    // --- getInt ---

    public function test_get_int_existing_key(): void {
        $_REQUEST['limit'] = '42';
        $request = new Request();
        $this->assertEquals(42, $request->getInt('limit'));
    }

    public function test_get_int_missing_key_returns_default(): void {
        $request = new Request();
        $this->assertEquals(0, $request->getInt('missing'));
        $this->assertEquals(100, $request->getInt('missing', 100));
    }

    public function test_get_int_trims_and_casts(): void {
        $_REQUEST['id'] = '  123  ';
        $request = new Request();
        $this->assertEquals(123, $request->getInt('id'));
    }

    public function test_get_int_handles_non_numeric(): void {
        $_REQUEST['bad'] = 'not_a_number';
        $request = new Request();
        $this->assertEquals(0, $request->getInt('bad'));
    }

    // --- getFloat ---

    public function test_get_float_existing_key(): void {
        $_REQUEST['rate'] = '3.14';
        $request = new Request();
        $this->assertEquals(3.14, $request->getFloat('rate'));
    }

    public function test_get_float_missing_key_returns_default(): void {
        $request = new Request();
        $this->assertEquals(0.0, $request->getFloat('missing'));
        $this->assertEquals(1.5, $request->getFloat('missing', 1.5));
    }

    // --- getBool ---

    public function test_get_bool_true_values(): void {
        $trueValues = ['1', 'true', 't', 'on', 'TRUE', 'True', 'T', 'ON'];
        foreach ($trueValues as $value) {
            $_REQUEST['flag'] = $value;
            $request = new Request();
            $this->assertTrue($request->getBool('flag'), "Expected '$value' to be truthy");
        }
    }

    public function test_get_bool_false_values(): void {
        $falseValues = ['0', 'false', 'f', 'off', 'no', '', 'FALSE', 'False'];
        foreach ($falseValues as $value) {
            $_REQUEST['flag'] = $value;
            $request = new Request();
            $this->assertFalse($request->getBool('flag'), "Expected '$value' to be falsy");
        }
    }

    public function test_get_bool_missing_key_returns_default(): void {
        $request = new Request();
        $this->assertFalse($request->getBool('missing'));
        $this->assertTrue($request->getBool('missing', true));
    }

    public function test_get_bool_integers(): void {
        $_REQUEST['flag'] = 1;
        $request = new Request();
        $this->assertTrue($request->getBool('flag'));

        $_REQUEST['flag'] = 0;
        $request = new Request();
        $this->assertFalse($request->getBool('flag'));
    }

    // --- getArray ---

    public function test_get_array_comma_separated_string(): void {
        $_REQUEST['ids'] = '1, 2, 3';
        $request = new Request();
        $this->assertEquals(['1', '2', '3'], $request->getArray('ids'));
    }

    public function test_get_array_empty_string(): void {
        $_REQUEST['ids'] = '';
        $request = new Request();
        $this->assertEquals([], $request->getArray('ids'));
    }

    public function test_get_array_missing_key_returns_default(): void {
        $request = new Request();
        $this->assertEquals([], $request->getArray('missing'));
        $this->assertEquals(['default'], $request->getArray('missing', ['default']));
    }

    public function test_get_array_from_actual_array(): void {
        $_REQUEST['ids'] = ['1', '2', '3'];
        $request = new Request();
        $this->assertEquals(['1', '2', '3'], $request->getArray('ids'));
    }

    public function test_get_array_drops_nested_arrays(): void {
        // i.e. JSON body {"ids": [[1,2], 3, {"a": 4}]}
        $_REQUEST['ids'] = [[1, 2], ' 3 ', ['a' => 'b'], '4'];
        $request = new Request();
        $this->assertEquals([1 => '3', 3 => '4'], $request->getArray('ids'));
    }

    public function test_get_array_all_nested_returns_empty(): void {
        $_REQUEST['ids'] = [['a'], ['b']];
        $request = new Request();
        $this->assertEquals([], $request->getArray('ids'));
    }

    // --- non-scalar values ---

    public function test_get_string_array_value_returns_default(): void {
        // i.e. ?name[]=foo, must not emit "Array to string conversion"
        $_REQUEST['name'] = ['foo'];
        $request = new Request();
        $this->assertEquals('', $request->getString('name'));
        $this->assertEquals('fallback', $request->getString('name', 'fallback'));
    }

    public function test_get_int_array_value_returns_default(): void {
        $_REQUEST['limit'] = ['10'];
        $request = new Request();
        $this->assertEquals(0, $request->getInt('limit'));
        $this->assertEquals(20, $request->getInt('limit', 20));
    }

    public function test_get_float_array_value_returns_default(): void {
        $_REQUEST['ratio'] = ['1.5'];
        $request = new Request();
        $this->assertEquals(0.0, $request->getFloat('ratio'));
        $this->assertEquals(1.5, $request->getFloat('ratio', 1.5));
    }

    public function test_get_bool_array_value_returns_default(): void {
        // an array is truthy in php, but ?flag[]=1 should not count as "on"
        $_REQUEST['flag'] = ['1'];
        $request = new Request();
        $this->assertFalse($request->getBool('flag'));
        $this->assertTrue($request->getBool('flag', true));
    }

    public function test_getters_with_nested_array_do_not_warn(): void {
        $_REQUEST['ids'] = [['a']];
        $request = new Request();

        set_error_handler(function (int $errno, string $errstr): bool {
            $this->fail("unexpected warning: $errstr");
        });

        try {
            $this->assertEquals([], $request->getArray('ids'));
            $this->assertEquals('', $request->getString('ids'));
            $this->assertEquals(0, $request->getInt('ids'));
            $this->assertEquals(0.0, $request->getFloat('ids'));
            $this->assertFalse($request->getBool('ids'));
        } finally {
            restore_error_handler();
        }
    }

    // --- getRaw ---

    public function test_get_raw_returns_unsanitized(): void {
        $_REQUEST['html'] = '  <b>Bold</b>  ';
        $request = new Request();
        $this->assertEquals('  <b>Bold</b>  ', $request->getRaw('html'));
    }

    public function test_get_raw_missing_returns_null(): void {
        $request = new Request();
        $this->assertNull($request->getRaw('missing'));
    }

    // --- has ---

    public function test_has_existing_key(): void {
        $_REQUEST['key'] = 'value';
        $request = new Request();
        $this->assertTrue($request->has('key'));
    }

    public function test_has_missing_key(): void {
        $request = new Request();
        $this->assertFalse($request->has('missing'));
    }

    public function test_has_with_null_value(): void {
        $_REQUEST['key'] = null;
        $request = new Request();
        $this->assertTrue($request->has('key'));
    }

    // --- only ---

    public function test_only_returns_subset(): void {
        $_REQUEST = ['a' => 1, 'b' => 2, 'c' => 3];
        $request = new Request();
        $result = $request->only(['a', 'c']);
        $this->assertEquals(['a' => 1, 'c' => 3], $result);
    }

    public function test_only_with_missing_keys(): void {
        $_REQUEST = ['a' => 1];
        $request = new Request();
        $result = $request->only(['a', 'b', 'c']);
        $this->assertEquals(['a' => 1, 'b' => null, 'c' => null], $result);
    }

    // --- Static _to_bool ---

    public function test_static_to_bool(): void {
        $this->assertTrue(Request::_to_bool('1'));
        $this->assertTrue(Request::_to_bool('true'));
        $this->assertTrue(Request::_to_bool('on'));
        $this->assertTrue(Request::_to_bool(true));
        $this->assertTrue(Request::_to_bool(1));

        $this->assertFalse(Request::_to_bool('0'));
        $this->assertFalse(Request::_to_bool('false'));
        $this->assertFalse(Request::_to_bool('off'));
        $this->assertFalse(Request::_to_bool(false));
        $this->assertFalse(Request::_to_bool(0));
        $this->assertFalse(Request::_to_bool(''));
    }

    // --- Chaining ---

    public function test_chaining_from_methods(): void {
        $_POST['login'] = 'admin';
        $_GET['limit']  = '10';
        $_REQUEST['id'] = '42';

        $request = new Request();

        // Chaining should return the same instance
        $this->assertSame($request, $request->fromRequest());
        $this->assertSame($request, $request->fromPost());
        $this->assertSame($request, $request->fromGet());
    }

    // --- fromBody ---

    public function test_from_body_with_json_data(): void {
        $data = ['name' => 'test', 'count' => 42, 'flag' => true];
        $request = new Request($data);
        $this->assertEquals('test', $request->getString('name'));
        $this->assertEquals(42, $request->getInt('count'));
        $this->assertTrue($request->getBool('flag'));
    }

    public function test_from_body_missing_key_returns_default(): void {
        $request = new Request([]);
        $this->assertEquals('', $request->getString('missing'));
        $this->assertEquals(99, $request->getInt('missing', 99));
        $this->assertFalse($request->getBool('missing'));
    }

    public function test_from_body_all_returns_data(): void {
        $data = ['a' => 1, 'b' => 2];
        $request = new Request($data);
        $this->assertEquals($data, $request->all());
    }

    public function test_from_body_has(): void {
        $data = ['key' => 'value'];
        $request = new Request($data);
        $this->assertTrue($request->has('key'));
        $this->assertFalse($request->has('missing'));
    }

    // --- Edge cases ---

    public function test_get_int_with_special_characters(): void {
        $_REQUEST['num'] = '  123abc  ';
        $request = new Request();
        $this->assertEquals(123, $request->getInt('num'));
    }

    public function test_get_float_with_special_characters(): void {
        $_REQUEST['float'] = '  3.14xyz  ';
        $request = new Request();
        $this->assertEquals(3.14, $request->getFloat('float'));
    }

    // --- getFloat from specific sources ---

    public function test_get_float_from_post(): void {
        $_POST['rate'] = '2.71';
        $request = new Request();
        $this->assertEquals(2.71, $request->fromPost()->getFloat('rate'));
    }

    public function test_get_float_from_get(): void {
        $_GET['rate'] = '1.41';
        $request = new Request();
        $this->assertEquals(1.41, $request->fromGet()->getFloat('rate'));
    }

    // --- getArray from specific sources ---

    public function test_get_array_from_post(): void {
        $_POST['ids'] = '10, 20, 30';
        $request = new Request();
        $this->assertEquals(['10', '20', '30'], $request->fromPost()->getArray('ids'));
    }

    public function test_get_array_from_get(): void {
        $_GET['ids'] = ['a', 'b', 'c'];
        $request = new Request();
        $this->assertEquals(['a', 'b', 'c'], $request->fromGet()->getArray('ids'));
    }

    // --- getRaw from specific sources ---

    public function test_get_raw_from_post(): void {
        $_POST['html'] = '  <b>unsanitized</b>  ';
        $request = new Request();
        $this->assertEquals('  <b>unsanitized</b>  ', $request->fromPost()->getRaw('html'));
    }

    public function test_get_raw_from_get(): void {
        $_GET['val'] = 'raw_value';
        $request = new Request();
        $this->assertEquals('raw_value', $request->fromGet()->getRaw('val'));
    }

    // --- has from specific sources ---

    public function test_has_from_post(): void {
        $_POST = ['exists' => null, 'other' => 'val'];
        $request = new Request();
        $this->assertTrue($request->fromPost()->has('exists'));
        $this->assertFalse($request->fromPost()->has('missing'));
    }

    public function test_has_from_get(): void {
        $_GET = ['exists' => '', 'other' => 'val'];
        $request = new Request();
        $this->assertTrue($request->fromGet()->has('exists'));
        $this->assertFalse($request->fromGet()->has('missing'));
    }

    // --- all() from specific sources ---

    public function test_all_from_post(): void {
        $_POST = ['a' => 1, 'b' => 'two'];
        $request = new Request();
        $this->assertEquals(['a' => 1, 'b' => 'two'], $request->fromPost()->all());
    }

    public function test_all_from_get(): void {
        $_GET = ['x' => 'foo', 'y' => 'bar'];
        $request = new Request();
        $this->assertEquals(['x' => 'foo', 'y' => 'bar'], $request->fromGet()->all());
    }

    public function test_all_from_request(): void {
        $_REQUEST = ['r' => 'req'];
        $request = new Request();
        $this->assertEquals(['r' => 'req'], $request->fromRequest()->all());
    }

    // --- from() direct method ---

    public function test_from_with_source_constant(): void {
        $_POST['key'] = 'post_val';
        $_GET['key']  = 'get_val';
        $request = new Request();

        $this->assertEquals('post_val', $request->from(Request::SOURCE_POST)->getString('key'));
        $this->assertEquals('get_val', $request->from(Request::SOURCE_GET)->getString('key'));
    }

    public function test_from_returns_same_instance(): void {
        $request = new Request();
        $this->assertSame($request, $request->from(Request::SOURCE_REQUEST));
    }

    // --- Static _to_bool edge cases ---

    public function test_static_to_bool_string_t(): void {
        $this->assertTrue(Request::_to_bool('t'));
        $this->assertTrue(Request::_to_bool('T'));
    }

    public function test_static_to_bool_empty_string(): void {
        $this->assertFalse(Request::_to_bool(''));
    }

    public function test_static_to_bool_null(): void {
        $this->assertFalse(Request::_to_bool(null));
    }

    // --- fromBody() real parsing tests ---

    public function test_from_body_parses_json_content_type(): void {
        $mockInput = json_encode(['name' => 'alice', 'age' => 30]);
        $_SERVER['CONTENT_TYPE'] = 'application/json';

        // Use a mock php://input via temp stream
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $mockInput);
        rewind($stream);
        $original = stream_get_wrappers();
        // Override php://input by replacing the stream
        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = $mockInput;

        $request = new Request();
        $this->assertEquals('alice', $request->fromBody()->getString('name'));
        $this->assertEquals(30, $request->fromBody()->getInt('age'));

        stream_wrapper_restore('php');
    }

    public function test_from_body_parses_form_urlencoded_content_type(): void {
        $mockInput = 'user=bob&role=admin';
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = $mockInput;

        $request = new Request();
        $this->assertEquals('bob', $request->fromBody()->getString('user'));
        $this->assertEquals('admin', $request->fromBody()->getString('role'));

        stream_wrapper_restore('php');
    }

    public function test_from_body_empty_body_returns_empty_array(): void {
        $_SERVER['CONTENT_TYPE'] = 'application/json';

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = '';

        $request = new Request();
        $this->assertEquals('', $request->fromBody()->getString('missing'));
        $this->assertFalse($request->fromBody()->has('anything'));

        stream_wrapper_restore('php');
    }

    public function test_from_body_invalid_json_returns_empty_array(): void {
        $_SERVER['CONTENT_TYPE'] = 'application/json';

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = '{invalid json}';

        $request = new Request();
        $this->assertEquals('', $request->fromBody()->getString('missing'));

        stream_wrapper_restore('php');
    }

    public function test_from_body_unknown_content_type_returns_empty_array(): void {
        $_SERVER['CONTENT_TYPE'] = 'text/plain';

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = 'some raw text';

        $request = new Request();
        $this->assertEquals('', $request->fromBody()->getString('missing'));

        stream_wrapper_restore('php');
    }

    public function test_from_body_idempotent(): void {
        $mockInput = json_encode(['key' => 'value1']);
        $_SERVER['CONTENT_TYPE'] = 'application/json';

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = $mockInput;

        $request = new Request();
        $result1 = $request->fromBody()->getString('key');
        // Second call should return same value without re-reading
        $result2 = $request->fromBody()->getString('key');
        $this->assertEquals('value1', $result1);
        $this->assertEquals('value1', $result2);

        stream_wrapper_restore('php');
    }

    public function test_from_body_returns_same_instance(): void {
        $request = new Request();
        $this->assertSame($request, $request->fromBody());
    }

    public function test_from_body_with_json_charset(): void {
        $mockInput = json_encode(['key' => 'val']);
        $_SERVER['CONTENT_TYPE'] = 'application/json; charset=utf-8';

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = $mockInput;

        $request = new Request();
        $this->assertEquals('val', $request->fromBody()->getString('key'));

        stream_wrapper_restore('php');
    }

    public function test_from_body_with_text_json_content_type(): void {
        $mockInput = json_encode(['key' => 'val']);
        $_SERVER['CONTENT_TYPE'] = 'text/json';

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = $mockInput;

        $request = new Request();
        $this->assertEquals('val', $request->fromBody()->getString('key'));

        stream_wrapper_restore('php');
    }

    public function test_from_body_json_array_becomes_numeric_keys(): void {
        $mockInput = json_encode(['a', 'b', 'c']);
        $_SERVER['CONTENT_TYPE'] = 'application/json';

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', 'MockPhpStream');
        MockPhpStream::$content = $mockInput;

        $request = new Request();
        $bodyData = $request->fromBody()->all();
        // JSON array decodes to indexed array
        $this->assertEquals(['a', 'b', 'c'], $bodyData);
        // Numeric key access works
        $this->assertEquals('a', $request->fromBody()->getString('0'));

        stream_wrapper_restore('php');
    }

    // --- Constructor null data ---

    public function test_constructor_null_uses_superglobals(): void {
        $_REQUEST['key'] = 'from_request';
        $request = new Request(null);
        $this->assertEquals('from_request', $request->getString('key'));
    }

    public function test_constructor_with_empty_array(): void {
        $request = new Request([]);
        $this->assertEquals('', $request->getString('any_key'));
        $this->assertFalse($request->has('any_key'));
    }
}

/**
 * Stream wrapper to mock php://input for fromBody() tests.
 */
class MockPhpStream {
    public static string $content = '';
    private int $position = 0;
    private array $stat = [
        'size' => 0,
    ];

    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool {
        $this->position = 0;
        $this->stat['size'] = strlen(static::$content);
        return true;
    }

    public function stream_read(int $count): string {
        $remaining = $this->stat['size'] - $this->position;
        $to_read = min($count, $remaining);
        $data = substr(static::$content, $this->position, $to_read);
        $this->position += $to_read;
        return $data;
    }

    public function stream_eof(): bool {
        return $this->position >= $this->stat['size'];
    }

    public function stream_stat(): array {
        return $this->stat;
    }

    public function url_stat(string $path, int $flags): array {
        return [
            'size' => strlen(static::$content),
        ];
    }
}
