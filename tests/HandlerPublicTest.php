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
}
