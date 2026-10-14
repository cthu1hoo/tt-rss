<?php
/**
 * Unit tests for TOTP code comparison (UserHelper::otp_code_equals).
 *
 * No database involved: check_otp() itself needs the stored secret, while the
 * comparison primitive is pure and is the part that carries the security
 * properties (constant-time compare, leading zero handling, no leeway).
 */
final class OtpCodeTest extends PHPUnit\Framework\TestCase {

    public function test_accepts_identical_code(): void {
        $this->assertTrue(UserHelper::otp_code_equals("123456", "123456"));
    }

    public function test_accepts_code_submitted_as_int(): void {
        $this->assertTrue(UserHelper::otp_code_equals("123456", 123456));
    }

    /**
     * Codes with a leading zero survive the (int) cast done on request
     * parameters: "012345" arrives as 12345 and has to be padded back.
     */
    public function test_handles_leading_zero_after_int_cast(): void {
        $this->assertTrue(UserHelper::otp_code_equals("012345", 12345));
        $this->assertTrue(UserHelper::otp_code_equals("000123", 123));
        $this->assertTrue(UserHelper::otp_code_equals("000000", 0));
    }

    public function test_rejects_wrong_code(): void {
        $this->assertFalse(UserHelper::otp_code_equals("123456", "123457"));
        $this->assertFalse(UserHelper::otp_code_equals("123456", 123457));
    }

    public function test_rejects_empty_or_non_numeric_code(): void {
        $this->assertFalse(UserHelper::otp_code_equals("123456", ""));
        $this->assertFalse(UserHelper::otp_code_equals("123456", "abcdef"));
        $this->assertFalse(UserHelper::otp_code_equals("123456", 0));
    }

    /** A code of a different length must not match even if numerically equal. */
    public function test_rejects_longer_code(): void {
        $this->assertFalse(UserHelper::otp_code_equals("123456", "0123456"));
        $this->assertFalse(UserHelper::otp_code_equals("123456", "1234567"));
    }

    /**
     * Regression: the previous implementation compared with == after casting
     * both sides, so 123456 vs "123456 " / numeric strings relied on juggling.
     */
    public function test_comparison_is_exact_on_strings(): void {
        $this->assertFalse(UserHelper::otp_code_equals("123456", " 123456"));
        $this->assertFalse(UserHelper::otp_code_equals("123456", "123456.0"));
    }
}
