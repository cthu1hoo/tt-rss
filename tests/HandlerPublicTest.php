<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests for Handler_Public helpers.
 */
final class HandlerPublicTest extends TestCase {

    // --- parse_resetpass_token ---

    public function test_parse_resetpass_token_valid(): void {
        $this->assertEquals([1764000000, 'deadbeef'],
            Handler_Public::parse_resetpass_token('1764000000:deadbeef'));
    }

    public function test_parse_resetpass_token_with_colon_in_token(): void {
        $this->assertEquals([1764000000, 'a:b'],
            Handler_Public::parse_resetpass_token('1764000000:a:b'));
    }

    public function test_parse_resetpass_token_null_for_never_requested(): void {
        // resetpass_token is NULL for every user who never requested a reset
        $this->assertNull(Handler_Public::parse_resetpass_token(null));
        $this->assertNull(Handler_Public::parse_resetpass_token(''));
    }

    public function test_parse_resetpass_token_malformed(): void {
        $this->assertNull(Handler_Public::parse_resetpass_token('1764000000'));
        $this->assertNull(Handler_Public::parse_resetpass_token('1764000000:'));
        $this->assertNull(Handler_Public::parse_resetpass_token(':deadbeef'));
    }

    public function test_parse_resetpass_token_non_numeric_timestamp(): void {
        $this->assertEquals([0, 'deadbeef'],
            Handler_Public::parse_resetpass_token('garbage:deadbeef'));
    }

    // --- reset_request_too_soon (per account mail throttle) ---

    private const NOW = 1764000000;

    public function test_reset_request_allows_first_request(): void {
        // a user who never requested a reset has NULL in the database
        $this->assertFalse(Handler_Public::reset_request_too_soon(null, self::NOW));
        $this->assertFalse(Handler_Public::reset_request_too_soon('', self::NOW));
    }

    public function test_reset_request_blocks_request_right_after_previous_one(): void {
        $stored = (self::NOW - 1) . ':deadbeef';
        $this->assertTrue(Handler_Public::reset_request_too_soon($stored, self::NOW));
    }

    public function test_reset_request_blocks_request_inside_the_interval(): void {
        $stored = (self::NOW - 59) . ':deadbeef';
        $this->assertTrue(Handler_Public::reset_request_too_soon($stored, self::NOW, 60));
    }

    public function test_reset_request_allows_request_outside_the_interval(): void {
        $stored = (self::NOW - 61) . ':deadbeef';
        $this->assertFalse(Handler_Public::reset_request_too_soon($stored, self::NOW, 60));
    }

    public function test_reset_request_allows_request_with_malformed_token(): void {
        $this->assertFalse(Handler_Public::reset_request_too_soon('garbage', self::NOW));
    }
}
