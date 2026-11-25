<?php
use PHPUnit\Framework\TestCase;

final class FeedsTest extends TestCase {

    protected function setUp(): void {
        $_SESSION['uid'] = 1;
    }

    protected function tearDown(): void {
        unset($_SESSION['uid']);
        Config::set(Config::ENCRYPTION_KEY, '');
        FeedsTestPayload::$instantiated = false;
    }

    /**
     * Test _get_title for all special feed IDs that return hardcoded strings.
     * These do not require a database connection.
     */
    public function test_get_title_special_feeds(): void {
        $this->assertEquals(
            __("Starred articles"),
            Feeds::_get_title(Feeds::FEED_STARRED)
        );
        $this->assertEquals(
            __("Published articles"),
            Feeds::_get_title(Feeds::FEED_PUBLISHED)
        );
        $this->assertEquals(
            __("Fresh articles"),
            Feeds::_get_title(Feeds::FEED_FRESH)
        );
        $this->assertEquals(
            __("All articles"),
            Feeds::_get_title(Feeds::FEED_ALL)
        );
        $this->assertEquals(
            __("Archived articles"),
            Feeds::_get_title(Feeds::FEED_ARCHIVED)
        );
        $this->assertEquals(
            __("Recently read"),
            Feeds::_get_title(Feeds::FEED_RECENTLY_READ)
        );
    }

    /**
     * Test _get_title for the error feed ID.
     * FEED_ERROR (-7) is < 0 and >= LABEL_BASE_INDEX, so it falls through
     * to the final else branch which returns the id as a string.
     */
    public function test_get_title_error_feed(): void {
        $this->assertEquals(
            "-7",
            Feeds::_get_title(Feeds::FEED_ERROR)
        );
    }

    /**
     * Test _get_title with a non-numeric string id falls through to the
     * final else branch.
     */
    public function test_get_title_non_numeric_id(): void {
        $this->assertEquals(
            "some-string-id",
            Feeds::_get_title("some-string-id")
        );
    }

    // ------------------------------------------------------------------------
    // decrypt_feed_pass() — payload must never instantiate classes
    // ------------------------------------------------------------------------

    private function setEncryptionKey(string $key): void {
        Config::set(Config::ENCRYPTION_KEY, $key);
    }

    public function test_decrypt_feed_pass_returns_input_without_encryption_key(): void {
        $this->setEncryptionKey('');

        $this->assertEquals('plaintext-password', Feeds::decrypt_feed_pass('plaintext-password'));
    }

    public function test_decrypt_feed_pass_round_trip(): void {
        $this->setEncryptionKey(bin2hex(Crypt::generate_key()));

        $stored = base64_encode(serialize(Crypt::encrypt_string('hunter2')));

        $this->assertEquals('hunter2', Feeds::decrypt_feed_pass($stored));
    }

    public function test_decrypt_feed_pass_does_not_instantiate_classes(): void {
        $this->setEncryptionKey(bin2hex(Crypt::generate_key()));

        $stored = base64_encode(serialize(new FeedsTestPayload()));

        // allowed_classes => false turns this into __PHP_Incomplete_Class, so the payload
        // is rejected and the original value comes back untouched
        $this->assertEquals($stored, Feeds::decrypt_feed_pass($stored));
        $this->assertFalse(FeedsTestPayload::$instantiated);
    }

    public function test_decrypt_feed_pass_tolerates_garbage(): void {
        $this->setEncryptionKey(bin2hex(Crypt::generate_key()));

        $this->assertEquals('not-serialized', Feeds::decrypt_feed_pass('not-serialized'));
    }
}

class FeedsTestPayload {
    public static bool $instantiated = false;

    // __wakeup only runs when the object is actually restored by unserialize()
    public function __wakeup(): void {
        self::$instantiated = true;
    }
}
