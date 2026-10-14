<?php

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the SSRF policy engine of UrlHelper:
 * CIDR matching, blocked (private/reserved) ranges, whitelisting overrides.
 */
final class UrlHelperSsrfTest extends TestCase {

    private string $original_allowed_cidrs;

    protected function setUp(): void {
        $this->original_allowed_cidrs = (string) Config::get(Config::SSRF_ALLOWED_CIDRS);
    }

    protected function tearDown(): void {
        Config::set(Config::SSRF_ALLOWED_CIDRS, $this->original_allowed_cidrs);
    }

    // ------------------------------------------------------------------------
    // ip_in_cidr
    // ------------------------------------------------------------------------

    public function test_ip_in_cidr_exact_host_match(): void {
        $this->assertTrue(UrlHelper::ip_in_cidr('10.0.0.1', '10.0.0.1/32'));
        $this->assertFalse(UrlHelper::ip_in_cidr('10.0.0.2', '10.0.0.1/32'));
    }

    public function test_ip_in_cidr_bare_ip_means_full_match(): void {
        $this->assertTrue(UrlHelper::ip_in_cidr('10.0.0.1', '10.0.0.1'));
        $this->assertFalse(UrlHelper::ip_in_cidr('10.0.0.2', '10.0.0.1'));
    }

    public function test_ip_in_cidr_classful_boundaries(): void {
        $this->assertTrue(UrlHelper::ip_in_cidr('10.255.255.255', '10.0.0.0/8'));
        $this->assertFalse(UrlHelper::ip_in_cidr('11.0.0.0', '10.0.0.0/8'));

        // RFC1918 second range is /12: 172.16.0.0 - 172.31.255.255
        $this->assertTrue(UrlHelper::ip_in_cidr('172.16.0.0', '172.16.0.0/12'));
        $this->assertTrue(UrlHelper::ip_in_cidr('172.31.255.255', '172.16.0.0/12'));
        $this->assertFalse(UrlHelper::ip_in_cidr('172.15.255.255', '172.16.0.0/12'));
        $this->assertFalse(UrlHelper::ip_in_cidr('172.32.0.0', '172.16.0.0/12'));
    }

    public function test_ip_in_cidr_ipv6(): void {
        $this->assertTrue(UrlHelper::ip_in_cidr('::1', '::1/128'));
        $this->assertTrue(UrlHelper::ip_in_cidr('fe80::abcd', 'fe80::/10'));
        // fe80::/10 ends at febf::; fec0::1 is outside of it
        $this->assertFalse(UrlHelper::ip_in_cidr('fec0::1', 'fe80::/10'));
        $this->assertTrue(UrlHelper::ip_in_cidr('fd12:3456::1', 'fc00::/7'));
        $this->assertFalse(UrlHelper::ip_in_cidr('fe80::1', 'fc00::/7'));
    }

    public function test_ip_in_cidr_family_mismatch_never_matches(): void {
        $this->assertFalse(UrlHelper::ip_in_cidr('10.0.0.1', '::/128'));
        $this->assertFalse(UrlHelper::ip_in_cidr('::1', '127.0.0.0/8'));
    }

    public function test_ip_in_cidr_ipv4_mapped_ipv6_compares_as_ipv4(): void {
        // ::ffff:10.0.0.1 is IPv4-mapped and should match the IPv4 range
        $this->assertTrue(UrlHelper::ip_in_cidr('::ffff:10.0.0.1', '10.0.0.0/8'));
        $this->assertFalse(UrlHelper::ip_in_cidr('::ffff:11.0.0.1', '10.0.0.0/8'));
    }

    public function test_ip_in_cidr_invalid_inputs_return_false(): void {
        $this->assertFalse(UrlHelper::ip_in_cidr('garbage', '10.0.0.0/8'));
        $this->assertFalse(UrlHelper::ip_in_cidr('10.0.0.1', 'garbage'));
        $this->assertFalse(UrlHelper::ip_in_cidr('10.0.0.1', 'garbage/8'));
    }

    // ------------------------------------------------------------------------
    // is_blocked_ip
    // ------------------------------------------------------------------------

    public function test_blocked_ip_ipv4_ranges(): void {
        $blocked = [
            '127.0.0.1',          // loopback
            '127.255.255.255',    // loopback (whole /8)
            '0.0.0.0',            // "this" network
            '10.1.2.3',           // RFC1918
            '172.20.0.1',         // RFC1918
            '192.168.42.42',      // RFC1918
            '100.64.0.1',         // CGNAT
            '169.254.169.254',    // link-local / cloud metadata endpoints
        ];

        foreach ($blocked as $ip) {
            $this->assertTrue(UrlHelper::is_blocked_ip($ip), "$ip should be blocked");
        }
    }

    public function test_blocked_ip_public_addresses_not_blocked(): void {
        $allowed = [
            '8.8.8.8',
            '1.1.1.1',
            '100.63.255.255',     // just below CGNAT range
            '100.128.0.0',        // just above CGNAT range
            '172.15.0.1',         // just below RFC1918 second range
            '172.32.0.0',         // just above RFC1918 second range
            '::',
            '2001:4860::8888',    // public IPv6 (Google DNS)
        ];

        foreach ($allowed as $ip) {
            $this->assertFalse(UrlHelper::is_blocked_ip($ip), "$ip should not be blocked");
        }
    }

    public function test_blocked_ip_ipv6_ranges(): void {
        $this->assertTrue(UrlHelper::is_blocked_ip('::1'));
        $this->assertTrue(UrlHelper::is_blocked_ip('fc00::1'));
        $this->assertTrue(UrlHelper::is_blocked_ip('fe80::1'));
    }

    public function test_blocked_ip_ipv4_mapped_ipv6_loopback(): void {
        $this->assertTrue(UrlHelper::is_blocked_ip('::ffff:127.0.0.1'));
    }

    // ------------------------------------------------------------------------
    // ssrf_check_ips / ssrf_check_host (with whitelisting)
    // ------------------------------------------------------------------------

    public function test_ssrf_check_ips_accepts_public_addresses(): void {
        $this->assertSame('', UrlHelper::ssrf_check_ips(['8.8.8.8']));
    }

    public function test_ssrf_check_ips_rejects_private_address(): void {
        $this->assertNotSame('', UrlHelper::ssrf_check_ips(['10.0.0.1']));
    }

    public function test_ssrf_check_ips_rejects_mixed_list_with_one_private(): void {
        // round-robin DNS with one private address must not slip through
        $this->assertNotSame('', UrlHelper::ssrf_check_ips(['8.8.8.8', '10.0.0.1']));
    }

    public function test_ssrf_check_ips_rejects_empty_resolution(): void {
        $this->assertNotSame('', UrlHelper::ssrf_check_ips([]));
    }

    public function test_ssrf_check_ips_whitelist_overrides_blocklist(): void {
        Config::set(Config::SSRF_ALLOWED_CIDRS, '10.0.0.0/8,192.168.0.0/16');

        $this->assertSame('', UrlHelper::ssrf_check_ips(['10.0.0.1']));
        $this->assertSame('', UrlHelper::ssrf_check_ips(['192.168.1.1', '8.8.8.8']));

        // addresses outside the whitelist are still blocked
        $this->assertNotSame('', UrlHelper::ssrf_check_ips(['172.16.0.1']));
    }

    public function test_resolve_host_ips_returns_literal_ips_unchanged(): void {
        $this->assertSame(['127.0.0.1'], UrlHelper::resolve_host_ips('127.0.0.1'));
        $this->assertSame(['::1'], UrlHelper::resolve_host_ips('[::1]'));
    }

}
