<?php

require_once __DIR__ . '/../include/controls_compat.php';

final class ControlsCompatTest extends \PHPUnit\Framework\TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/tt-rss-controls-compat-test-' . uniqid();
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempDir);
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }

    // --- stylesheet_tag ---

    public function test_stylesheet_tag_basic(): void
    {
        $file = $this->tempDir . '/test.css';
        file_put_contents($file, 'body {}');

        $result = stylesheet_tag($file);

        $this->assertStringContainsString('<link', $result);
        $this->assertStringContainsString('rel="stylesheet"', $result);
        $this->assertStringContainsString('type="text/css"', $result);
        $this->assertStringContainsString('data-orig-href="' . $file . '"', $result);
        $this->assertStringContainsString('href="' . $file . '?', $result);
        $this->assertStringContainsString((string) filemtime($file), $result);
        $this->assertStringEndsWith("/>\n", $result);
    }

    public function test_stylesheet_tag_with_extra_attributes(): void
    {
        $file = $this->tempDir . '/override.css';
        file_put_contents($file, 'body {}');

        $result = stylesheet_tag($file, ['media' => 'print', 'title' => 'alt']);

        $this->assertStringContainsString('media="print"', $result);
        $this->assertStringContainsString('title="alt"', $result);
        // extra attributes should come after defaults
        $this->assertStringContainsString('data-orig-href="' . $file . '"', $result);
    }

    public function test_stylesheet_tag_escapes_attributes(): void
    {
        $file = $this->tempDir . '/special.css';
        file_put_contents($file, 'body {}');

        $result = stylesheet_tag($file, ['title' => 'Test & "quotes"']);

        $this->assertStringContainsString('title="Test &amp; &quot;quotes&quot;"', $result);
    }

    // --- javascript_tag ---

    public function test_javascript_tag_basic(): void
    {
        $file = $this->tempDir . '/app.js';
        file_put_contents($file, '// app');

        $result = javascript_tag($file);

        $this->assertStringContainsString('<script', $result);
        $this->assertStringContainsString('type="text/javascript"', $result);
        $this->assertStringContainsString('charset="utf-8"', $result);
        $this->assertStringContainsString('src="' . $file . '?', $result);
        $this->assertStringContainsString((string) filemtime($file), $result);
        $this->assertStringContainsString('></script>', $result);
        $this->assertMatchesRegularExpression('/>\s*<\/script>\s*$/', $result);
    }

    public function test_javascript_tag_with_extra_attributes(): void
    {
        $file = $this->tempDir . '/module.js';
        file_put_contents($file, '// module');

        $result = javascript_tag($file, ['defer' => true, 'data-module' => 'auth']);

        $this->assertStringContainsString('defer="1"', $result);
        $this->assertStringContainsString('data-module="auth"', $result);
    }

    public function test_javascript_tag_escapes_attributes(): void
    {
        $file = $this->tempDir . '/special.js';
        file_put_contents($file, '// special');

        $result = javascript_tag($file, ['data-desc' => 'A & "B"']);

        $this->assertStringContainsString('data-desc="A &amp; &quot;B&quot;"', $result);
    }

    // --- format_* ---

    public function test_format_warning_basic(): void
    {
        $result = format_warning('Something went wrong');

        $this->assertEquals(
            '<div class="alert" id="">Something went wrong</div>',
            $result
        );
    }

    public function test_format_warning_with_id(): void
    {
        $result = format_warning('Warning msg', 'warn-1');

        $this->assertStringContainsString('id="warn-1"', $result);
        $this->assertStringContainsString('Warning msg', $result);
    }

    public function test_format_notice_basic(): void
    {
        $result = format_notice('Just a notice');

        $this->assertEquals(
            '<div class="alert alert-info" id="">Just a notice</div>',
            $result
        );
    }

    public function test_format_notice_with_id(): void
    {
        $result = format_notice('Info msg', 'info-1');

        $this->assertStringContainsString('id="info-1"', $result);
        $this->assertStringContainsString('alert-info', $result);
    }

    public function test_format_error_basic(): void
    {
        $result = format_error('An error occurred');

        $this->assertEquals(
            '<div class="alert alert-danger" id="">An error occurred</div>',
            $result
        );
    }

    public function test_format_error_with_id(): void
    {
        $result = format_error('Fatal error', 'err-1');

        $this->assertStringContainsString('id="err-1"', $result);
        $this->assertStringContainsString('alert-danger', $result);
    }

    public function test_format_warning_xss(): void
    {
        $result = format_warning('<script>alert(1)</script>');

        $this->assertStringContainsString('&lt;script&gt;', $result);
        $this->assertStringNotContainsString('<script>', $result);
    }

    public function test_format_notice_xss(): void
    {
        $result = format_notice('<b>Bold</b>');

        $this->assertStringContainsString('&lt;b&gt;Bold&lt;/b&gt;', $result);
        $this->assertStringNotContainsString('<b>', $result);
    }

    public function test_format_error_xss(): void
    {
        $result = format_error('<img onerror="alert(1)">');

        $this->assertStringContainsString('&lt;img', $result);
        $this->assertStringNotContainsString('onerror="', $result);
    }

    public function test_format_xss_id_attribute(): void
    {
        $result = format_warning('msg', '"><script>alert(1)</script>');

        $this->assertStringContainsString('id="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $result);
        $this->assertStringNotContainsString('<script>', $result);
    }

    // --- print_* ---

    public function test_print_notice_output(): void
    {
        // print_notice() calls print which coerces int 1 to string "1"
        // because the return type is declared as string
        ob_start();
        $result = print_notice('Notice');
        $output = ob_get_clean();

        $this->assertStringContainsString('alert-info', $output);
        $this->assertStringContainsString('Notice', $output);
        $this->assertSame('1', $result);
    }

    public function test_print_warning_output(): void
    {
        ob_start();
        $result = print_warning('Warning');
        $output = ob_get_clean();

        $this->assertStringContainsString('alert', $output);
        $this->assertStringContainsString('Warning', $output);
        $this->assertSame('1', $result);
    }

    public function test_print_error_output(): void
    {
        ob_start();
        $result = print_error('Error');
        $output = ob_get_clean();

        $this->assertStringContainsString('alert-danger', $output);
        $this->assertStringContainsString('Error', $output);
        $this->assertSame('1', $result);
    }
}
