<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests for UpdateDaemon helpers which don't need a database.
 */
final class UpdateDaemonTest extends TestCase {

    // --- parse_pending_feeds ---

    public function test_parse_pending_feeds_valid(): void {
        $this->assertEquals([[1, 2, 3], [10, 20]],
            UpdateDaemon::parse_pending_feeds('[[1,2,3],[10,20]]'));
    }

    public function test_parse_pending_feeds_empty_lists(): void {
        $this->assertEquals([[], []],
            UpdateDaemon::parse_pending_feeds('[[],[]]'));
    }

    public function test_parse_pending_feeds_casts_to_int(): void {
        $this->assertEquals([[1, 2], [3]],
            UpdateDaemon::parse_pending_feeds('[["1","2"],["3"]]'));
    }

    public function test_parse_pending_feeds_reindexes_owners(): void {
        // RSSUtils::get_pending_feeds() returns array_unique() which can leave gaps,
        // json_encode() turns that into an object
        $this->assertEquals([[1, 2], [10, 20]],
            UpdateDaemon::parse_pending_feeds('[[1,2],{"1":10,"2":20}]'));
    }

    public function test_parse_pending_feeds_subprocess_failure(): void {
        // php error / db down / empty output
        foreach (['', 'null', 'not json', '[]', '[[]]', '[[],[],[]]', '{"a":1}', '[]:[]'] as $output) {
            $this->assertNull(UpdateDaemon::parse_pending_feeds($output),
                "expected null for output: '$output'");
        }
    }

    public function test_parse_pending_feeds_wrong_types(): void {
        $this->assertNull(UpdateDaemon::parse_pending_feeds('[1,2]'));
        $this->assertNull(UpdateDaemon::parse_pending_feeds('["a","b"]'));
    }
}
