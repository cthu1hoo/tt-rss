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

    public function test_get_string_strips_html_tags(): void {
        $_REQUEST['html'] = '<b>Bold</b> and <i>italic</i>';
        $request = new Request();
        $this->assertEquals('Bold and italic', $request->getString('html'));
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

    public function test_get_array_strips_tags(): void {
        $_REQUEST['tags'] = '<b>1</b>, 2, 3';
        $request = new Request();
        $this->assertEquals(['1', '2', '3'], $request->getArray('tags'));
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

    public function test_get_string_with_special_characters(): void {
        $_REQUEST['special'] = '  <script>alert("xss")</script>  ';
        $request = new Request();
        $this->assertEquals('alert("xss")', $request->getString('special'));
    }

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
}
