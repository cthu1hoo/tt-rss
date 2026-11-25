<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests for Handler_Metrics::is_authorized() — token comparison for /metrics.
 */
final class HandlerMetricsTest extends TestCase {

    // --- no token configured: endpoint stays public (documented in docs/Metrics.md) ---

    public function test_is_authorized_allows_any_token_when_secret_not_configured(): void {
        $this->assertTrue(Handler_Metrics::is_authorized('', ''));
        $this->assertTrue(Handler_Metrics::is_authorized('whatever', ''));
        $this->assertTrue(Handler_Metrics::is_authorized('', false));
    }

    // --- token configured: it has to match ---

    public function test_is_authorized_accepts_matching_token(): void {
        $this->assertTrue(Handler_Metrics::is_authorized('s3cret', 's3cret'));
    }

    public function test_is_authorized_rejects_mismatching_token(): void {
        $this->assertFalse(Handler_Metrics::is_authorized('wrong', 's3cret'));
    }

    public function test_is_authorized_rejects_empty_token_when_secret_configured(): void {
        $this->assertFalse(Handler_Metrics::is_authorized('', 's3cret'));
    }

    public function test_is_authorized_rejects_prefix_of_secret(): void {
        // a plain === comparison would also fail here, but this pins the behaviour
        // against anyone reintroducing a substring/strncmp style check
        $this->assertFalse(Handler_Metrics::is_authorized('s3cr', 's3cret'));
        $this->assertFalse(Handler_Metrics::is_authorized('s3cret1', 's3cret'));
    }
}
