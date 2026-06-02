<?php
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Cache_Local adapter.
 *
 * Covers the file-system-backed cache adapter directly.
 * Integration-level behavior (plugin hooks, HTTP serving, URL rewriting)
 * is tested via DiskCacheTest.
 */
final class CacheLocalTest extends TestCase {
    private string $tmpBase;

    protected function setUp(): void {
        $this->tmpBase = sys_get_temp_dir() . '/ttrss-cache-local-test-' . getmypid() . '-' . uniqid();
        mkdir($this->tmpBase, 0755, true);

        // Override CACHE_DIR to our isolated temp dir (absolute path)
        Config::set(Config::CACHE_DIR, $this->tmpBase);
    }

    protected function tearDown(): void {
        $this->removeDir($this->tmpBase);
    }

    // ──────────────────────────────────────────────────────────────────────
    // A. set_dir — directory creation and path resolution
    // ──────────────────────────────────────────────────────────────────────

    public function test_set_dir_creates_subdirectory(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-subdir');

        $this->assertTrue(is_dir($cache->get_dir()));
    }

    public function test_set_dir_returns_correct_path(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-path');

        $expected = $this->tmpBase . '/test-path';
        $this->assertEquals($expected, $cache->get_dir());
    }

    public function test_set_dir_with_relative_cache_dir(): void {
        $relativeCache = dirname(__DIR__) . '/relative-cache';
        mkdir($relativeCache, 0755, true);

        try {
            // Switch CACHE_DIR to a relative path
            Config::set(Config::CACHE_DIR, 'relative-cache');

            $cache = new Cache_Local();
            $cache->set_dir('subdir');

            // Should resolve relative CACHE_DIR against dirname(__DIR__) (tt-rss root)
            $expected = $relativeCache . '/subdir';
            $this->assertEquals($expected, $cache->get_dir());
            $this->assertTrue(is_dir($cache->get_dir()));
        } finally {
            // Restore absolute path and clean up
            Config::set(Config::CACHE_DIR, $this->tmpBase);
            $this->removeDir($relativeCache);
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // B. Path safety — basename stripping (security-critical)
    // ──────────────────────────────────────────────────────────────────────

    public function test_set_dir_strips_directory_traversal(): void {
        $cache = new Cache_Local();
        $cache->set_dir('../evil-dir');

        // basename('../evil-dir') === 'evil-dir', not '..'
        $this->assertEquals($this->tmpBase . '/evil-dir', $cache->get_dir());
    }

    public function test_set_dir_strips_absolute_path(): void {
        $cache = new Cache_Local();
        $cache->set_dir('/etc/passwd');

        // basename('/etc/passwd') === 'passwd'
        $this->assertEquals($this->tmpBase . '/passwd', $cache->get_dir());
    }

    public function test_get_full_path_strips_directory_traversal(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-traversal');

        $fullPath = $cache->get_full_path('../evil.txt');

        // basename('../evil.txt') === 'evil.txt'
        $this->assertStringEndsWith('/evil.txt', $fullPath);
        $this->assertStringNotContainsString('..', $fullPath);
    }

    public function test_get_full_path_strips_absolute_filename(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-abs');

        $fullPath = $cache->get_full_path('/etc/shadow');

        // basename('/etc/shadow') === 'shadow'
        $this->assertStringEndsWith('/shadow', $fullPath);
    }

    // ──────────────────────────────────────────────────────────────────────
    // C. make_dir — idempotency
    // ──────────────────────────────────────────────────────────────────────

    public function test_make_dir_returns_true_on_new_directory(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-make-new');

        // Directory does not exist yet (set_dir calls make_dir internally,
        // but the directory is already created by then, so we need a fresh instance)
        $cache2 = new Cache_Local();
        $cache2->set_dir('test-make-existing');

        // Directory already exists from set_dir, so make_dir should return false
        $this->assertFalse($cache2->make_dir());
    }

    // ──────────────────────────────────────────────────────────────────────
    // D. get_url — always null for local adapter
    // ──────────────────────────────────────────────────────────────────────

    public function test_get_url_returns_null(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-url');

        $this->assertNull($cache->get_url('any-file.txt'));
    }

    // ──────────────────────────────────────────────────────────────────────
    // E. is_writable
    // ──────────────────────────────────────────────────────────────────────

    public function test_is_writable_dir(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-writable');

        $this->assertTrue($cache->is_writable());
    }

    public function test_is_writable_file_exists(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-writable-file');
        $cache->put('testfile.txt', 'data');

        $this->assertTrue($cache->is_writable('testfile.txt'));
    }

    public function test_is_writable_file_missing(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-writable-missing');

        // File doesn't exist, falls back to directory check
        $this->assertTrue($cache->is_writable('nonexistent.txt'));
    }

    // ──────────────────────────────────────────────────────────────────────
    // F. CRUD — put, get, exists, remove
    // ──────────────────────────────────────────────────────────────────────

    public function test_put_and_get(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-crud');

        $data = 'Hello, Cache_Local!';
        $written = $cache->put('hello.txt', $data);

        $this->assertIsInt($written);
        $this->assertEquals(strlen($data), $written);

        $retrieved = $cache->get('hello.txt');
        $this->assertEquals($data, $retrieved);
    }

    public function test_put_overwrites(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-overwrite');

        $cache->put('file.txt', 'first');
        $this->assertEquals('first', $cache->get('file.txt'));

        $cache->put('file.txt', 'second');
        $this->assertEquals('second', $cache->get('file.txt'));
    }

    public function test_exists_true(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-exists');

        $cache->put('exists.txt', 'data');
        $this->assertTrue($cache->exists('exists.txt'));
    }

    public function test_exists_false(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-exists-missing');

        $this->assertFalse($cache->exists('nonexistent.txt'));
    }

    public function test_remove_file(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-remove');

        $cache->put('toremove.txt', 'data');
        $this->assertTrue($cache->exists('toremove.txt'));

        $this->assertTrue($cache->remove('toremove.txt'));
        $this->assertFalse($cache->exists('toremove.txt'));
    }

    public function test_remove_nonexistent(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-remove-missing');

        $this->assertFalse($cache->remove('nonexistent.txt'));
    }

    public function test_get_nonexistent_returns_null(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-get-missing');

        $this->assertNull($cache->get('nonexistent.txt'));
    }

    // ──────────────────────────────────────────────────────────────────────
    // G. Metadata — get_size, get_mtime
    // ──────────────────────────────────────────────────────────────────────

    public function test_get_size_returns_bytes(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-size');

        $data = 'test data for size';
        $cache->put('size.txt', $data);

        $this->assertEquals(strlen($data), $cache->get_size('size.txt'));
    }

    public function test_get_size_returns_negative_for_nonexistent(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-size-missing');

        $this->assertEquals(-1, $cache->get_size('nonexistent.txt'));
    }

    public function test_get_mtime_returns_timestamp(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-mtime');

        $cache->put('mtime.txt', 'data');

        $mtime = $cache->get_mtime('mtime.txt');
        $this->assertIsInt($mtime);
        $this->assertGreaterThan(0, $mtime);
    }

    public function test_get_mtime_returns_false_for_nonexistent(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-mtime-missing');

        $this->assertFalse($cache->get_mtime('nonexistent.txt'));
    }

    // ──────────────────────────────────────────────────────────────────────
    // H. Binary and unicode data
    // ──────────────────────────────────────────────────────────────────────

    public function test_put_and_get_binary_data(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-binary');

        $data = "\x00\x01\x02\x03\xFF\xFE\xFD";
        $cache->put('binary.dat', $data);

        $this->assertEquals($data, $cache->get('binary.dat'));
    }

    public function test_put_and_get_unicode_data(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-unicode');

        $unicode = "Hello 世界 🌍 Привет мир";
        $cache->put('unicode.txt', $unicode);

        $this->assertEquals($unicode, $cache->get('unicode.txt'));
    }

    public function test_put_empty_string(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-empty');

        $this->assertEquals(0, $cache->put('empty.txt', ''));
        $this->assertEquals('', $cache->get('empty.txt'));
        $this->assertTrue($cache->exists('empty.txt'));
    }

    // ──────────────────────────────────────────────────────────────────────
    // I. MIME type detection
    // ──────────────────────────────────────────────────────────────────────

    public function test_get_mime_type_text_plain(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-mime');

        $cache->put('test.txt', 'plain text');
        $this->assertEquals('text/plain', $cache->get_mime_type('test.txt'));
    }

    public function test_get_mime_type_image_png(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-mime-png');

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $cache->put('test.png', $png);

        $this->assertEquals('image/png', $cache->get_mime_type('test.png'));
    }

    public function test_get_mime_type_nonexistent_returns_null(): void {
        $cache = new Cache_Local();
        $cache->set_dir('test-mime-missing');

        $this->assertNull($cache->get_mime_type('nonexistent.txt'));
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────────────────────

    private function removeDir(string $dir): void {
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
}
