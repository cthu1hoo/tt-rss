<?php
use PHPUnit\Framework\TestCase;

final class FeedsTest extends TestCase {

	protected function setUp(): void {
		$_SESSION['uid'] = 1;
	}

	protected function tearDown(): void {
		unset($_SESSION['uid']);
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

	/**
	 * Test _get_title with cat=true delegates to _get_cat_title.
	 * Since _get_cat_title requires a DB, we just verify the method
	 * signature and that it doesn't throw for a special case.
	 * (A full test would be an integration test.)
	 */
	public function test_get_title_cat_flag(): void {
		// cat=true with a real cat ID would need DB; skip here.
		$this->markTestSkipped("Requires database for cat title lookup.");
	}

	/**
	 * Test _get_title with a numeric feed id (id > 0) requires DB.
	 */
	public function test_get_title_numeric_feed_id(): void {
		$this->markTestSkipped("Requires database for feed title lookup.");
	}

	/**
	 * Test _get_title with a label id (id < LABEL_BASE_INDEX) requires DB.
	 */
	public function test_get_title_label_id(): void {
		$this->markTestSkipped("Requires database for label title lookup.");
	}
}
