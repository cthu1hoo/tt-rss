<?php
use PHPUnit\Framework\TestCase;

final class ErrorsTest extends TestCase {

    public function test_error_constants_exist(): void {
        $this->assertEquals("E_SUCCESS", Errors::E_SUCCESS);
        $this->assertEquals("E_UNAUTHORIZED", Errors::E_UNAUTHORIZED);
        $this->assertEquals("E_UNKNOWN_METHOD", Errors::E_UNKNOWN_METHOD);
        $this->assertEquals("E_UNKNOWN_PLUGIN", Errors::E_UNKNOWN_PLUGIN);
        $this->assertEquals("E_SCHEMA_MISMATCH", Errors::E_SCHEMA_MISMATCH);
        $this->assertEquals("E_URL_SCHEME_MISMATCH", Errors::E_URL_SCHEME_MISMATCH);
    }

    public function test_to_array_basic(): void {
        $result = Errors::to_array("E_UNAUTHORIZED");

        $this->assertArrayHasKey("error", $result);
        $this->assertEquals("E_UNAUTHORIZED", $result["error"]["code"]);
        $this->assertEquals([], $result["error"]["params"]);
    }

    public function test_to_array_with_params(): void {
        $result = Errors::to_array("E_SCHEMA_MISMATCH", ["expected" => "1.0", "got" => "2.0"]);

        $this->assertEquals("E_SCHEMA_MISMATCH", $result["error"]["code"]);
        $this->assertEquals(["expected" => "1.0", "got" => "2.0"], $result["error"]["params"]);
    }

    public function test_to_array_returns_valid_structure(): void {
        $result = Errors::to_array("E_UNKNOWN_METHOD");
        $this->assertJson(json_encode($result));
    }

    public function test_format_libxml_error(): void {
        $error = new LibXMLError();
        $error->level = LIBXML_ERR_FATAL;
        $error->code = 123;
        $error->message = "Test error message";
        $error->line = 42;
        $error->column = 7;
        $error->file = "test.xml";

        $result = Errors::format_libxml_error($error);

        $this->assertEquals(
            "LibXML error 123 at line 42 (column 7): Test error message",
            $result
        );
    }

    public function test_format_libxml_error_empty_message(): void {
        $error = new LibXMLError();
        $error->level = LIBXML_ERR_FATAL;
        $error->code = 456;
        $error->message = "";
        $error->line = 1;
        $error->column = 1;

        $result = Errors::format_libxml_error($error);

        $this->assertEquals(
            "LibXML error 456 at line 1 (column 1): ",
            $result
        );
    }
}
