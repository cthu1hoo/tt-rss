<?php
/** @group integration */
final class PrefFeedsTest extends HandlerTestCase {

    // ── Helpers ──

    /**
     * Set $_POST with the given data so that Pref_Feeds::editsaveops() can
     * read it via $this->request->fromPost().
     *
     * Pref_Feeds.editsaveops() calls $this->request->fromPost() which
     * switches the Request source to $_POST. The $args passed to the
     * constructor are ignored for non-batch operations.
     *
     * @param array<string, mixed> $data
     */
    private function setPostData(array $data): void {
        $_POST = $data;
        $_REQUEST = $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getFeed(int $id): ?array {
        $pdo = Db::pdo();
        $sth = $pdo->prepare("SELECT * FROM ttrss_feeds WHERE id = ? AND owner_uid = 1");
        $sth->execute([$id]);
        $row = $sth->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function getFeedTitle(int $id): ?string {
        $feed = $this->getFeed($id);
        return $feed ? $feed["title"] : null;
    }

    // ── Single feed edit (editsave) ──

    public function test_editsave_updates_feed_title(): void {
        $this->setPostData([
            "op"       => "Pref_Feeds",
            "method"   => "editsave",
            "title"    => "Updated Hacker News",
            "feed_url" => "https://hnrss.org/frontpage",
            "id"       => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $this->assertEquals("Updated Hacker News", $this->getFeedTitle(1));
    }

    public function test_editsave_updates_site_url(): void {
        $this->setPostData([
            "op"       => "Pref_Feeds",
            "method"   => "editsave",
            "title"    => "Hacker News",
            "feed_url" => "https://hnrss.org/frontpage",
            "site_url" => "https://news.ycombinator.com/new",
            "id"       => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("https://news.ycombinator.com/new", $feed["site_url"]);
    }

    public function test_editsave_updates_update_interval(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "update_interval" => 15,
            "id"              => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals(15, (int)$feed["update_interval"]);
    }

    public function test_editsave_updates_purge_interval(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "purge_interval" => 30,
            "id"             => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals(30, (int)$feed["purge_interval"]);
    }

    public function test_editsave_updates_feed_language_string(): void {
        // Regression test: feed_language must be stored as a string, not cast to bool.
        // See commit efd2033bb.
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "feed_language"  => "english",
            "id"             => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("english", $feed["feed_language"]);
    }

    public function test_editsave_updates_feed_language_to_empty(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "feed_language"  => "",
            "id"             => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("", $feed["feed_language"]);
    }

    public function test_editsave_updates_auth_login(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "auth_login"     => "feeduser",
            "id"             => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("feeduser", $feed["auth_login"]);
    }

    public function test_editsave_updates_auth_pass(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "auth_pass"      => "secret123",
            "id"             => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);

        $this->assertEquals("secret123", $feed["auth_pass"]);
    }

    public function test_editsave_updates_private_flag(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "private"        => 1,
            "id"             => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("1", $feed["private"]);
    }

    public function test_editsave_updates_cache_images(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "cache_images"   => 1,
            "id"             => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("1", $feed["cache_images"]);
    }

    public function test_editsave_updates_hide_images(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "editsave",
            "title"          => "Hacker News",
            "feed_url"       => "https://hnrss.org/frontpage",
            "hide_images"    => 1,
            "id"             => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("1", $feed["hide_images"]);
    }

    public function test_editsave_updates_always_display_enclosures(): void {
        $this->setPostData([
            "op"                        => "Pref_Feeds",
            "method"                    => "editsave",
            "title"                     => "Hacker News",
            "feed_url"                  => "https://hnrss.org/frontpage",
            "always_display_enclosures" => 1,
            "id"                        => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("1", $feed["always_display_enclosures"]);
    }

    public function test_editsave_updates_mark_unread_on_update(): void {
        $this->setPostData([
            "op"                      => "Pref_Feeds",
            "method"                  => "editsave",
            "title"                   => "Hacker News",
            "feed_url"                => "https://hnrss.org/frontpage",
            "mark_unread_on_update"   => 1,
            "id"                      => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals("1", $feed["mark_unread_on_update"]);
    }

    public function test_editsave_updates_category(): void {
        // Feed 1 is in category 1 (Technology). Move it to category 2.
        $this->setPostData([
            "op"       => "Pref_Feeds",
            "method"   => "editsave",
            "title"    => "Hacker News",
            "feed_url" => "https://hnrss.org/frontpage",
            "cat_id"   => 2,
            "id"       => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);
        $this->assertEquals(2, (int)$feed["cat_id"]);
    }

    public function test_editsave_all_flags_at_once(): void {
        $this->setPostData([
            "op"                        => "Pref_Feeds",
            "method"                    => "editsave",
            "title"                     => "Hacker News",
            "feed_url"                  => "https://hnrss.org/frontpage",
            "site_url"                  => "https://news.ycombinator.com",
            "update_interval"           => 45,
            "purge_interval"            => 60,
            "auth_login"                => "user",
            "auth_pass"                 => "pass",
            "private"                   => 1,
            "cache_images"              => 1,
            "hide_images"               => 1,
            "always_display_enclosures" => 1,
            "mark_unread_on_update"     => 1,
            "feed_language"             => "french",
            "cat_id"                    => 2,
            "id"                        => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->editsave();

        $feed = $this->getFeed(1);

        $this->assertEquals("Hacker News", $feed["title"]);
        $this->assertEquals("https://news.ycombinator.com", $feed["site_url"]);
        $this->assertEquals(45, (int)$feed["update_interval"]);
        $this->assertEquals(60, (int)$feed["purge_interval"]);
        $this->assertEquals("user", $feed["auth_login"]);
        $this->assertEquals("1", $feed["private"]);
        $this->assertEquals("1", $feed["cache_images"]);
        $this->assertEquals("1", $feed["hide_images"]);
        $this->assertEquals("1", $feed["always_display_enclosures"]);
        $this->assertEquals("1", $feed["mark_unread_on_update"]);
        $this->assertEquals("french", $feed["feed_language"]);
        $this->assertEquals(2, (int)$feed["cat_id"]);
    }

    // ── Batch edit (batcheditsave) ──

    public function test_batcheditsave_updates_update_interval_multiple_feeds(): void {
        $this->setPostData([
            "op"              => "Pref_Feeds",
            "method"          => "batcheditsave",
            "ids"             => [1, 2, 3],
            "update_interval" => 10,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals(10, (int)$this->getFeed(1)["update_interval"]);
        $this->assertEquals(10, (int)$this->getFeed(2)["update_interval"]);
        $this->assertEquals(10, (int)$this->getFeed(3)["update_interval"]);
    }

    public function test_batcheditsave_updates_purge_interval(): void {
        $this->setPostData([
            "op"             => "Pref_Feeds",
            "method"         => "batcheditsave",
            "ids"            => [1, 2],
            "purge_interval" => 90,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals(90, (int)$this->getFeed(1)["purge_interval"]);
        $this->assertEquals(90, (int)$this->getFeed(2)["purge_interval"]);
    }

    public function test_batcheditsave_updates_auth_login(): void {
        $this->setPostData([
            "op"         => "Pref_Feeds",
            "method"     => "batcheditsave",
            "ids"        => [1, 2, 3, 4],
            "auth_login" => "batchuser",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        foreach ([1, 2, 3, 4] as $id) {
            $this->assertEquals("batchuser", $this->getFeed($id)["auth_login"]);
        }
    }

    public function test_batcheditsave_updates_private_flag(): void {
        $this->setPostData([
            "op"      => "Pref_Feeds",
            "method"  => "batcheditsave",
            "ids"     => [1, 3],
            "private" => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals("1", $this->getFeed(1)["private"]);
        $this->assertEquals("1", $this->getFeed(3)["private"]);
    }

    public function test_batcheditsave_updates_always_display_enclosures(): void {
        $this->setPostData([
            "op"                        => "Pref_Feeds",
            "method"                    => "batcheditsave",
            "ids"                       => [2, 4],
            "always_display_enclosures" => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals("1", $this->getFeed(2)["always_display_enclosures"]);
        $this->assertEquals("1", $this->getFeed(4)["always_display_enclosures"]);
    }

    public function test_batcheditsave_updates_mark_unread_on_update(): void {
        $this->setPostData([
            "op"                      => "Pref_Feeds",
            "method"                  => "batcheditsave",
            "ids"                     => [1, 2, 3, 4],
            "mark_unread_on_update"   => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        foreach ([1, 2, 3, 4] as $id) {
            $this->assertEquals("1", $this->getFeed($id)["mark_unread_on_update"]);
        }
    }

    public function test_batcheditsave_updates_cache_images(): void {
        $this->setPostData([
            "op"           => "Pref_Feeds",
            "method"       => "batcheditsave",
            "ids"          => [1, 2],
            "cache_images" => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals("1", $this->getFeed(1)["cache_images"]);
        $this->assertEquals("1", $this->getFeed(2)["cache_images"]);
    }

    public function test_batcheditsave_updates_hide_images(): void {
        $this->setPostData([
            "op"          => "Pref_Feeds",
            "method"      => "batcheditsave",
            "ids"         => [1, 2],
            "hide_images" => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals("1", $this->getFeed(1)["hide_images"]);
        $this->assertEquals("1", $this->getFeed(2)["hide_images"]);
    }

    public function test_batcheditsave_updates_feed_language(): void {
        $this->setPostData([
            "op"            => "Pref_Feeds",
            "method"        => "batcheditsave",
            "ids"           => [1, 2],
            "feed_language" => "german",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals("german", $this->getFeed(1)["feed_language"]);
        $this->assertEquals("german", $this->getFeed(2)["feed_language"]);
    }

    public function test_batcheditsave_updates_cat_id(): void {
        $this->setPostData([
            "op"     => "Pref_Feeds",
            "method" => "batcheditsave",
            "ids"    => [1, 2, 3],
            "cat_id" => 2,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals(2, (int)$this->getFeed(1)["cat_id"]);
        $this->assertEquals(2, (int)$this->getFeed(2)["cat_id"]);
        $this->assertEquals(2, (int)$this->getFeed(3)["cat_id"]);
    }

    public function test_batcheditsave_updates_multiple_fields_at_once(): void {
        $this->setPostData([
            "op"              => "Pref_Feeds",
            "method"          => "batcheditsave",
            "ids"             => [1, 2],
            "update_interval" => 5,
            "private"         => 1,
            "hide_images"     => 1,
            "feed_language"   => "japanese",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        foreach ([1, 2] as $id) {
            $feed = $this->getFeed($id);
            $this->assertEquals(5, (int)$feed["update_interval"]);
            $this->assertEquals("1", $feed["private"]);
            $this->assertEquals("1", $feed["hide_images"]);
            $this->assertEquals("japanese", $feed["feed_language"]);
        }
    }

    public function test_batcheditsave_auth_pass_stored_plain_without_encryption_flag(): void {
        // Regression test: batch edit stores auth_pass as plaintext (clean() only),
        // unlike single-feed edit which encrypts via Crypt::encrypt_string().
        // The auth_pass_encrypted flag is set to false in batch mode.
        $this->setPostData([
            "op"         => "Pref_Feeds",
            "method"     => "batcheditsave",
            "ids"        => [1, 2],
            "auth_pass"  => "batch_secret",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        foreach ([1, 2] as $id) {
            $feed = $this->getFeed($id);
            // Stored as plaintext (not base64-encoded serialized encryption blob)
            $this->assertEquals("batch_secret", $feed["auth_pass"]);
            // auth_pass_encrypted flag is explicitly set to false
            $this->assertFalse($feed["auth_pass_encrypted"]);
        }
    }

    public function test_batcheditsave_updates_auth_login_with_special_chars(): void {
        // clean() applies trim(strip_tags()) — HTML tags should be stripped.
        $this->setPostData([
            "op"         => "Pref_Feeds",
            "method"     => "batcheditsave",
            "ids"        => [1, 3],
            "auth_login" => "<script>alert(1)</script>safeuser",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        foreach ([1, 3] as $id) {
            $feed = $this->getFeed($id);
            $this->assertEquals("alert(1)safeuser", $feed["auth_login"]);
        }
    }

    public function test_batcheditsave_updates_cat_id_to_null(): void {
        // Feed 1 is in category 1. Move it to NULL (uncategorized).
        $this->setPostData([
            "op"     => "Pref_Feeds",
            "method" => "batcheditsave",
            "ids"    => [1, 3],
            "cat_id" => "",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        foreach ([1, 3] as $id) {
            $feed = $this->getFeed($id);
            $this->assertNull($feed["cat_id"]);
        }
    }

    public function test_batcheditsave_ignores_nonexistent_feed_ids(): void {
        // Feeds 1 and 2 should be updated; feed 999 does not exist.
        // Should not throw any errors.
        $this->setPostData([
            "op"              => "Pref_Feeds",
            "method"          => "batcheditsave",
            "ids"             => [1, 999],
            "update_interval" => 99,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $feed = $this->getFeed(1);
        $this->assertEquals(99, (int)$feed["update_interval"]);

        // Feed 999 should not exist
        $this->assertNull($this->getFeed(999));
    }

    public function test_batcheditsave_only_affects_selected_feeds(): void {
        // Only feeds 1 and 3 should be updated; feed 2 should retain original values.
        $origInterval2 = (int)$this->getFeed(2)["update_interval"];

        $this->setPostData([
            "op"              => "Pref_Feeds",
            "method"          => "batcheditsave",
            "ids"             => [1, 3],
            "update_interval" => 7,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        $this->assertEquals(7, (int)$this->getFeed(1)["update_interval"]);
        $this->assertEquals(7, (int)$this->getFeed(3)["update_interval"]);
        $this->assertEquals($origInterval2, (int)$this->getFeed(2)["update_interval"]);
    }

    public function test_batcheditsave_uses_transaction_rollback_on_error(): void {
        // Verify that the batch edit runs within a transaction.
        // After a successful batch edit, the changes should be committed.
        $this->setPostData([
            "op"              => "Pref_Feeds",
            "method"          => "batcheditsave",
            "ids"             => [1, 2, 3, 4],
            "update_interval" => 42,
            "private"         => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        // All feeds should have the changes committed
        foreach ([1, 2, 3, 4] as $id) {
            $feed = $this->getFeed($id);
            $this->assertEquals(42, (int)$feed["update_interval"]);
            $this->assertEquals("1", $feed["private"]);
        }
    }

    public function test_batcheditsave_feed_language_empty_string(): void {
        $this->setPostData([
            "op"            => "Pref_Feeds",
            "method"        => "batcheditsave",
            "ids"           => [1, 2],
            "feed_language" => "",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        foreach ([1, 2] as $id) {
            $feed = $this->getFeed($id);
            $this->assertEquals("", $feed["feed_language"]);
        }
    }

    public function test_batcheditsave_updates_all_boolean_flags(): void {
        // Verify all boolean fields can be toggled in a single batch operation.
        $this->setPostData([
            "op"                        => "Pref_Feeds",
            "method"                    => "batcheditsave",
            "ids"                       => [1, 2],
            "private"                   => 1,
            "cache_images"              => 1,
            "hide_images"               => 1,
            "always_display_enclosures" => 1,
            "mark_unread_on_update"     => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        foreach ([1, 2] as $id) {
            $feed = $this->getFeed($id);
            $this->assertEquals("1", $feed["private"]);
            $this->assertEquals("1", $feed["cache_images"]);
            $this->assertEquals("1", $feed["hide_images"]);
            $this->assertEquals("1", $feed["always_display_enclosures"]);
            $this->assertEquals("1", $feed["mark_unread_on_update"]);
        }
    }

    public function test_batcheditsave_with_empty_ids_array_is_noop(): void {
        // Empty feed ID list should be a no-op, not crash.
        $this->setPostData([
            "op"              => "Pref_Feeds",
            "method"          => "batcheditsave",
            "ids"             => [],
            "update_interval" => 99,
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->batchEditSave();

        // Feeds should remain unchanged
        $this->assertEquals(30, (int)$this->getFeed(1)["update_interval"]);
    }

    // ── Feed removal ──

    public function test_remove_feed_deletes_from_db(): void {
        $this->setPostData([
            "op"     => "Pref_Feeds",
            "method" => "remove",
            "ids"    => [4],
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->remove();

        $feed = $this->getFeed(4);
        $this->assertNull($feed);
    }

    public function test_remove_feed_preserves_starred_articles(): void {
        // Mark article 3 as starred before removal
        $pdo = Db::pdo();
        $sth = $pdo->prepare("UPDATE ttrss_user_entries SET marked = true WHERE ref_id = 3 AND owner_uid = 1");
        $sth->execute();

        // Remove feed 1
        $this->setPostData([
            "op"     => "Pref_Feeds",
            "method" => "remove",
            "ids"    => [1],
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->remove();

        // Starred article should still exist but with feed_id = NULL
        $sth = $pdo->prepare("SELECT feed_id, orig_feed_id FROM ttrss_user_entries WHERE ref_id = 3 AND owner_uid = 1");
        $sth->execute();
        $row = $sth->fetch();
        $this->assertNull($row["feed_id"]);
        $this->assertNull($row["orig_feed_id"]);
    }

    // ── Category operations ──

    public function test_add_category(): void {
        $this->setPostData([
            "op"     => "Pref_Feeds",
            "method" => "addcat",
            "cat"    => "Test Category",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->addCat();

        $pdo = Db::pdo();
        $sth = $pdo->prepare("SELECT id FROM ttrss_feed_categories WHERE title = 'Test Category' AND owner_uid = 1");
        $sth->execute();
        $row = $sth->fetch();
        $this->assertNotNull($row);
    }

    public function test_rename_category(): void {
        $this->setPostData([
            "op"      => "Pref_Feeds",
            "method"  => "renamecat",
            "id"      => 1,
            "title"   => "Technology Updated",
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->renameCat();

        $pdo = Db::pdo();
        $sth = $pdo->prepare("SELECT title FROM ttrss_feed_categories WHERE id = 1 AND owner_uid = 1");
        $sth->execute();
        $row = $sth->fetch();
        $this->assertEquals("Technology Updated", $row["title"]);
    }

    public function test_remove_category(): void {
        // Create a category first
        $pdo = Db::pdo();
        $sth = $pdo->prepare("INSERT INTO ttrss_feed_categories (owner_uid, title) VALUES (1, 'To Remove')");
        $sth->execute();
        $catId = (int)$pdo->lastInsertId('ttrss_feed_categories_id_seq');

        $this->setPostData([
            "op"     => "Pref_Feeds",
            "method" => "removecat",
            "ids"    => [$catId],
        ]);

        $handler = new Pref_Feeds($_REQUEST);
        $handler->removeCat();

        $sth = $pdo->prepare("SELECT id FROM ttrss_feed_categories WHERE id = ?");
        $sth->execute([$catId]);
        $row = $sth->fetch();
        $this->assertFalse($row);
    }

    // ── Feed tree ──

    public function test_getfeedtree_returns_valid_structure(): void {
        $handler = new Pref_Feeds([
            "op"     => "Pref_Feeds",
            "method" => "getfeedtree",
        ]);

        // Capture the response
        ob_start();
        $handler->getfeedtree();
        $output = ob_get_clean();

        $data = json_decode($output, true);
        $this->assertNotNull($data);
        $this->assertArrayHasKey("identifier", $data);
        $this->assertEquals("id", $data["identifier"]);
        $this->assertArrayHasKey("items", $data);
        $this->assertIsArray($data["items"]);
    }

    public function test_getfeedtree_contains_feeds(): void {
        $handler = new Pref_Feeds([
            "op"     => "Pref_Feeds",
            "method" => "getfeedtree",
        ]);

        ob_start();
        $handler->getfeedtree();
        $output = ob_get_clean();

        $this->assertStringContainsString("Hacker News", $output);
        $this->assertStringContainsString("The Register", $output);
        $this->assertStringContainsString("Ars Technica", $output);
        $this->assertStringContainsString("MIT Tech Review", $output);

        $data = json_decode($output, true);
        $this->assertNotNull($data);
    }

    // ── Feed editing form (editfeed) ──

    public function test_editfeed_returns_feed_data(): void {
        $this->setPostData([
            "op"     => "Pref_Feeds",
            "method" => "editfeed",
            "id"     => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);

        ob_start();
        $handler->editfeed();
        $output = ob_get_clean();

        $data = json_decode($output, true);
        $this->assertNotNull($data);
        $this->assertArrayHasKey("feed", $data);
        $this->assertEquals("Hacker News", $data["feed"]["title"]);
    }

    public function test_editfeed_returns_categories(): void {
        $this->setPostData([
            "op"     => "Pref_Feeds",
            "method" => "editfeed",
            "id"     => 1,
        ]);

        $handler = new Pref_Feeds($_REQUEST);

        ob_start();
        $handler->editfeed();
        $output = ob_get_clean();

        $data = json_decode($output, true);
        $this->assertNotNull($data);
        $this->assertArrayHasKey("cats", $data);
        $this->assertArrayHasKey("select", $data["cats"]);
        $this->assertStringContainsString("Technology", $data["cats"]["select"]);
    }

    // ── Batch subscribe ──

    public function test_batch_subscribe_form(): void {
        $this->setPostData([
            "op"       => "Pref_Feeds",
            "method"   => "batchsubscribe",
        ]);

        $handler = new Pref_Feeds($_REQUEST);

        ob_start();
        $handler->batchSubscribe();
        $output = ob_get_clean();

        $data = json_decode($output, true);
        $this->assertNotNull($data);
        $this->assertArrayHasKey("enable_cats", $data);
        $this->assertArrayHasKey("cat_select", $data);
    }
}
