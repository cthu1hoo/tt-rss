<?php
/** @group integration */
final class FeedsHeadlinesIntegrationTest extends DbTestCase {
    protected function setUp(): void {
        parent::setUp();

        // Ensure ALL articles are considered "fresh" regardless of when tests run.
        // Default FRESH_ARTICLE_MAX_AGE is 24 hours; seed data articles may be old.
        Prefs::set(Prefs::FRESH_ARTICLE_MAX_AGE, 999999, 1, null);
    }

    /**
     * _get_headlines returns a 9-element array:
     * [0] PDOResult — headline rows
     * [1] string — feed title
     * [2] string — feed site URL
     * [3] string — last error
     * [4] string — last updated
     * [5] array — search words
     * [6] int — always 1
     * [7] bool — whether virtual feed
     * [8] string — query error override (empty string on success)
     */
    public function test_get_headlines_return_structure(): void {
        $params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res, $feed_title, $feed_site_url, $last_error, $last_updated,
         $search_words, $flag, $is_vfeed, $query_error] = Feeds::_get_headlines($params, new Request());

        $this->assertIsObject($res, "Element 0 should be a PDO result set");
        $this->assertIsString($feed_title);
        $this->assertIsString($feed_site_url);
        $this->assertIsString($last_error);
        $this->assertIsString($last_updated);
        $this->assertIsArray($search_words);
        $this->assertEquals(1, $flag);
        $this->assertIsBool($is_vfeed);
        $this->assertIsString($query_error);

        // FEED_ALL is a virtual feed
        $this->assertTrue($is_vfeed);
        // No query error
        $this->assertEmpty($query_error);
    }

    // ── Feed ID queries ──

    public function test_get_headlines_by_feed_id(): void {
        $params = [
            "feed" => 1, // Hacker News
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res, $feed_title] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEquals("Hacker News", $feed_title);
        $this->assertGreaterThanOrEqual(3, count($headlines), "Feed 1 should have at least 3 articles");

        // All headlines should have required columns
        foreach ($headlines as $hl) {
            $this->assertArrayHasKey("id", $hl);
            $this->assertArrayHasKey("title", $hl);
            $this->assertArrayHasKey("guid", $hl);
            $this->assertArrayHasKey("feed_id", $hl);
            $this->assertArrayHasKey("unread", $hl);
            $this->assertArrayHasKey("marked", $hl);
        }
    }

    public function test_get_headlines_by_feed_id_empty(): void {
        // Feed id 999 does not exist
        $params = [
            "feed" => 999,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res, $feed_title] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEmpty($headlines);
    }

    public function test_get_headlines_by_feed_id_different_owner(): void {
        // Feed 1 exists but owner_uid=2 has no subscriptions
        $params = [
            "feed" => 1,
            "view_mode" => "all",
            "owner_uid" => 2,
        ];

        [$res] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEmpty($headlines, "Owner 2 should see no headlines for feed 1");
    }

    // ── Virtual feeds ──

    public function test_get_headlines_feed_all(): void {
        $params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res, $feed_title, , , , , , $is_vfeed] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertTrue($is_vfeed);
        // FEED_ALL returns all articles for the owner
        $this->assertGreaterThanOrEqual(11, count($headlines), "FEED_ALL should return all 11 seeded articles");
    }

    public function test_get_headlines_feed_starred(): void {
        $params = [
            "feed" => Feeds::FEED_STARRED,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res, , , , , , , $is_vfeed] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertTrue($is_vfeed);
        // seed.sql marks articles 3, 8, 11 as marked=true
        $this->assertEquals(3, count($headlines), "Should return exactly 3 starred articles");

        foreach ($headlines as $hl) {
            $this->assertTrue($hl["marked"], "Each starred headline should be marked");
        }
    }

    public function test_get_headlines_feed_fresh(): void {
        // Fresh articles: unread, score >= 0, entered within FRESH_ARTICLE_MAX_AGE hours
        // Unread articles in seed: 1,2,4,5,6,7,9,10 = 8 articles
        $params = [
            "feed" => Feeds::FEED_FRESH,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertGreaterThan(0, count($headlines), "Should return some fresh articles");

        foreach ($headlines as $hl) {
            $this->assertTrue($hl["unread"], "Each fresh headline should be unread");
        }
    }

    public function test_get_headlines_feed_recently_read(): void {
        // Articles 3, 8, 11 are marked=true in seed but have last_read=NULL.
        // Use _catchup_by_id to set last_read = NOW() so they qualify as
        // "recently read" (unread=false, last_read IS NOT NULL,
        // last_read > NOW() - INTERVAL '1 day').
        Article::_catchup_by_id([3, 8, 11], Article::CATCHUP_MODE_MARK_AS_READ, 1);

        $params = [
            "feed" => Feeds::FEED_RECENTLY_READ,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res, $feed_title, , , , , , $is_vfeed] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        // Virtual feed
        $this->assertTrue($is_vfeed);

        // Feed title should be "Recently read"
        $this->assertEquals("Recently read", $feed_title);

        // Exactly 3 articles should appear — the ones we just caught up
        $this->assertEquals(3, count($headlines));

        // Verify the correct article IDs are present
        $ids = array_column($headlines, "id");
        $this->assertEquals([3, 8, 11], $ids);

        // All should be read
        foreach ($headlines as $hl) {
            $this->assertFalse($hl["unread"], "Recently read articles should not be unread");
        }
    }

    // ── View modes ──

    public function test_get_headlines_view_mode_unread(): void {
        $params = [
            "feed" => 1, // Hacker News (has 3 articles: 2 unread, 1 read)
            "view_mode" => "unread",
            "owner_uid" => 1,
        ];

        [$res] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEquals(2, count($headlines), "Feed 1 should have 2 unread articles");

        foreach ($headlines as $hl) {
            $this->assertTrue($hl["unread"], "Each headline should be unread");
        }
    }

    public function test_get_headlines_view_mode_marked(): void {
        $params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "marked",
            "owner_uid" => 1,
        ];

        [$res] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        // seed.sql has 3 marked articles (ids 3, 8, 11)
        $this->assertEquals(3, count($headlines), "Should return 3 marked articles");

        foreach ($headlines as $hl) {
            $this->assertTrue($hl["marked"], "Each headline should be marked");
        }
    }

    public function test_get_headlines_view_mode_published(): void {
        $params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "published",
            "owner_uid" => 1,
        ];

        [$res] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        // Article 3 is published in seed data
        $this->assertCount(1, $headlines, "Should return exactly 1 published article");
        $this->assertEquals(3, $headlines[0]["id"], "Published article should be article 3");
    }

    // ── Pagination ──

    public function test_get_headlines_limit(): void {
        $params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "all",
            "limit" => 5,
            "owner_uid" => 1,
        ];

        [$res] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEquals(5, count($headlines), "Limit of 5 should return exactly 5 headlines");
    }

    public function test_get_headlines_offset(): void {
        // First call: limit=5, offset=0 (page 1)
        $params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "all",
            "limit" => 5,
            "offset" => 0,
            "owner_uid" => 1,
        ];

        [$res1] = Feeds::_get_headlines($params, new Request());
        $headlines_page1 = $res1->fetchAll(PDO::FETCH_ASSOC);

        // Second call: limit=5, offset=5 (page 2) — must use same limit to share matview
        $params["offset"] = 5;
        [$res2] = Feeds::_get_headlines($params, new Request());
        $headlines_page2 = $res2->fetchAll(PDO::FETCH_ASSOC);

        $this->assertCount(5, $headlines_page1);
        $this->assertCount(5, $headlines_page2);

        // Page 1 and page 2 should not overlap
        $page1_ids = array_column($headlines_page1, "id");
        $page2_ids = array_column($headlines_page2, "id");
        $overlap = array_intersect($page1_ids, $page2_ids);
        $this->assertEmpty($overlap, "Page 1 and page 2 should not overlap");

        // Together they should be 10 distinct articles
        $all_ids = array_merge($page1_ids, $page2_ids);
        $this->assertCount(10, array_unique($all_ids));
    }

    // ── Since ID ──

    public function test_get_headlines_since_id(): void {
        $params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "all",
            "since_id" => 5,
            "owner_uid" => 1,
        ];

        [$res] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        // Should only return articles with id > 5
        $ids = array_column($headlines, "id");
        foreach ($ids as $id) {
            $this->assertGreaterThan(5, $id, "All returned articles should have id > 5");
        }
    }

    // ── Category view ──

    public function test_get_headlines_cat_view(): void {
        // Category 1 = "Technology" (feeds 1, 2, 3)
        $params = [
            "feed" => 1, // category id
            "view_mode" => "all",
            "cat_view" => true,
            "owner_uid" => 1,
        ];

        [$res, $feed_title] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEquals("Technology", $feed_title);
        // Category 1 has 3 feeds with 3+3+2 = 8 articles
        $this->assertEquals(8, count($headlines), "Category Technology should have 8 articles");
    }

    public function test_get_headlines_cat_view_uncategorized(): void {
        $params = [
            "feed" => Feeds::CATEGORY_UNCATEGORIZED,
            "view_mode" => "all",
            "cat_view" => true,
            "owner_uid" => 1,
        ];

        [$res, $feed_title] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEquals("Uncategorized", $feed_title);
        // All seeded feeds have a category, so uncategorized should be empty
        $this->assertEmpty($headlines);
    }

    // ── Metadata ──

    public function test_get_headlines_metadata_feed(): void {
        $params = [
            "feed" => 1,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res, $feed_title, $feed_site_url, $last_error, $last_updated] = Feeds::_get_headlines($params, new Request());

        $this->assertEquals("Hacker News", $feed_title);
        $this->assertEquals("https://news.ycombinator.com", $feed_site_url);
        $this->assertEmpty($last_error);
    }

    public function test_get_headlines_metadata_category(): void {
        $params = [
            "feed" => 1,
            "view_mode" => "all",
            "cat_view" => true,
            "owner_uid" => 1,
        ];

        [$res, $feed_title] = Feeds::_get_headlines($params, new Request());

        $this->assertEquals("Technology", $feed_title);
    }

    // ── Headline columns ──

    public function test_get_headlines_columns(): void {
        $params = [
            "feed" => 1,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        [$res] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($headlines);

        $expected_columns = [
            "id", "date_entered", "guid", "title", "updated",
            "label_cache", "tag_cache", "always_display_enclosures",
            "site_url", "note", "num_comments", "comments",
            "int_id", "uuid", "lang", "hide_images",
            "unread", "feed_id", "marked", "published", "link",
            "last_read", "last_marked", "last_published",
            "content", "author", "score",
            "num_labels", "num_enclosures",
        ];

        foreach ($headlines as $hl) {
            foreach ($expected_columns as $col) {
                $this->assertArrayHasKey($col, $hl, "Missing column: $col");
            }
        }
    }

    // ── Feed with no articles for owner ──

    public function test_get_headlines_feed_not_subscribed(): void {
        // Feed 1 exists in the DB but owner_uid=2 has no ttrss_user_entries for it
        $params = [
            "feed" => 1,
            "view_mode" => "all",
            "owner_uid" => 2,
        ];

        [$res, $feed_title] = Feeds::_get_headlines($params, new Request());
        $headlines = $res->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEmpty($headlines);
        // Feed doesn't exist for owner_uid=2, so _get_title returns "Unknown feed"
        $this->assertEquals("Unknown feed (1)", $feed_title);
    }

    // ── _format_headlines_list helper ──

    /**
     * Invoke the private Feeds::_format_headlines_list method via reflection.
     */
    private function invokeFormatHeadlinesList(
        int $feed,
        string $viewMode = "all",
        int $limit = 30,
        bool $catView = false,
        int $offset = 0,
        string $overrideOrder = "",
        bool $includeChildren = true,
        string $orderBy = "",
        string $search = "",
        string $searchLanguage = "",
    ): array {
        $feeds = new Feeds([]);

        $method = new \ReflectionMethod(Feeds::class, "_format_headlines_list");
        $method->setAccessible(true);

        return $method->invoke(
            $feeds,
            $feed,
            $viewMode,
            $limit,
            $catView,
            $offset,
            $overrideOrder,
            $includeChildren,
            $orderBy,
            $search,
            $searchLanguage,
        );
    }

    // ── Return structure ──

    public function test_format_headlines_list_return_structure(): void {
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,      // Hacker News
            viewMode: "all",
            limit: 30,
        );

        // _format_headlines_list returns:
        // [0] topmost_article_ids — array of up to 3 article IDs
        // [1] headlines_count     — int count of formatted headlines
        // [2] feed                — the feed ID passed in
        // [3] disable_cache       — bool (false when no search)
        // [4] reply               — associative array with content/toolbar/search_query/is_vfeed
        $this->assertIsArray($result, "Return value should be an array");
        $this->assertCount(5, $result, "Should return exactly 5 elements");

        [$topmost_ids, $count, $feedId, $disableCache, $reply] = $result;

        // Element 0: topmost_article_ids — array of up to 3 ints
        $this->assertIsArray($topmost_ids);
        $this->assertLessThanOrEqual(3, count($topmost_ids));
        foreach ($topmost_ids as $id) {
            $this->assertIsInt($id);
        }

        // Element 1: headlines_count — int >= 0
        $this->assertIsInt($count);
        $this->assertGreaterThanOrEqual(0, $count);

        // Element 2: feed ID matches input
        $this->assertEquals(1, $feedId);

        // Element 3: disable_cache — bool (false when no search)
        $this->assertFalse($disableCache);

        // Element 4: reply — associative array
        $this->assertIsArray($reply);
        $this->assertArrayHasKey("content", $reply);
        $this->assertArrayHasKey("toolbar", $reply);
        $this->assertArrayHasKey("search_query", $reply);
    }

    public function test_format_headlines_list_content_is_array(): void {
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        /** @var array{content: mixed, toolbar: array, search_query: array} $reply */
        [, , , , $reply] = $result;

        // With articles present, content should be an array of formatted headlines
        $this->assertIsArray($reply["content"]);
        $this->assertNotEmpty($reply["content"]);
    }

    public function test_format_headlines_list_toolbar_structure(): void {
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        /** @var array{toolbar: array} $reply */
        [, , , , $reply] = $result;

        // toolbar should contain expected metadata keys
        $this->assertArrayHasKey("site_url", $reply["toolbar"]);
        $this->assertArrayHasKey("title", $reply["toolbar"]);
        $this->assertArrayHasKey("error", $reply["toolbar"]);
        $this->assertArrayHasKey("last_updated", $reply["toolbar"]);
        $this->assertArrayHasKey("plugin_menu_items", $reply["toolbar"]);
        $this->assertArrayHasKey("plugin_buttons", $reply["toolbar"]);

        // Verify toolbar values for feed 1 (Hacker News)
        $this->assertEquals("Hacker News", $reply["toolbar"]["title"]);
        $this->assertEquals("https://news.ycombinator.com", $reply["toolbar"]["site_url"]);
        $this->assertEmpty($reply["toolbar"]["error"]);
    }

    public function test_format_headlines_list_search_query(): void {
        // With no search term, both elements should be empty strings
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        /** @var array{search_query: array} $reply */
        [, , , , $reply] = $result;

        $this->assertEquals(["", ""], $reply["search_query"]);
    }

    public function test_format_headlines_list_search_query_with_params(): void {
        // With a search term, it should be reflected in the reply
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            search: "rust",
            searchLanguage: "english",
        );

        /** @var array{search_query: array} $reply */
        [, , , , $reply] = $result;

        $this->assertEquals(["rust", "english"], $reply["search_query"]);
    }

    // ── Formatted headline entry structure ──

    public function test_format_headlines_list_entry_keys(): void {
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply] = $result;

        $headlines = $reply["content"];
        $this->assertNotEmpty($headlines);

        // Each formatted headline should have these keys (set after processing)
        // Keys that are explicitly unset at the end of the method:
        //   date_entered, guid, last_published, last_marked, tag_cache,
        //   favicon_avg_color, uuid, label_cache, num_enclosures
        $unwanted_keys = [
            "date_entered", "guid", "last_published", "last_marked",
            "tag_cache", "favicon_avg_color", "uuid", "label_cache",
            "num_enclosures",
        ];

        foreach ($headlines as $hl) {
            // Keys that should exist after formatting
            $expected_keys = [
                "id", "title", "link", "author", "content_preview",
                "updated_long", "updated", "unread", "marked",
                "feed_id", "feed_title", "site_url", "num_comments",
                "buttons_left", "buttons", "enclosures", "tags",
                "imported", "hide_images",
            ];

            foreach ($expected_keys as $key) {
                $this->assertArrayHasKey($key, $hl, "Formatted headline should have key: $key");
            }

            // Keys that should NOT exist after formatting (unset at end of method)
            foreach ($unwanted_keys as $key) {
                $this->assertArrayNotHasKey($key, $hl, "Formatted headline should not have key: $key");
            }
        }
    }

    public function test_format_headlines_list_entry_ids(): void {
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply] = $result;

        $ids = array_column($reply["content"], "id");

        // Feed 1 (Hacker News) has articles with IDs 1, 2, 3
        sort($ids);
        $this->assertEquals([1, 2, 3], $ids);
    }

    public function test_format_headlines_list_content_preview(): void {
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply] = $result;

        foreach ($reply["content"] as $hl) {
            // content_preview should be a truncated version of the content
            $this->assertIsString($hl["content_preview"]);
            $this->assertLessThanOrEqual(250, strlen($hl["content_preview"]));
        }
    }

    public function test_format_headlines_list_tags(): void {
        // Article 1 has tag_cache = 'rust|open-source' in seed.sql
        // Tags are split by comma — since the separator is '|', explode(',', ...) yields one element
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply] = $result;

        // Find article with id=1
        $article1 = null;
        foreach ($reply["content"] as $hl) {
            if ($hl["id"] === 1) {
                $article1 = $hl;
                break;
            }
        }

        $this->assertNotNull($article1, "Should find article with id=1");
        // tag_cache is 'rust|open-source', split by comma gives ['rust|open-source']
        $this->assertEquals(["rust|open-source"], $article1["tags"]);
    }

    public function test_format_headlines_list_enclosures(): void {
        // seed.sql adds 2 enclosures for article id=1 (video/mp4 + image/jpeg)
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply] = $result;

        // Find article with id=1
        $article1 = null;
        foreach ($reply["content"] as $hl) {
            if ($hl["id"] === 1) {
                $article1 = $hl;
                break;
            }
        }

        $this->assertNotNull($article1, "Should find article with id=1");
        $this->assertArrayHasKey("enclosures", $article1);
        // enclosures should have 'formatted' (string) and 'entries' (array)
        $this->assertIsArray($article1["enclosures"]);
        $this->assertArrayHasKey("formatted", $article1["enclosures"]);
        $this->assertArrayHasKey("entries", $article1["enclosures"]);
    }

    // ── Pagination via _format_headlines_list ──

    public function test_format_headlines_list_limit(): void {
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            limit: 2,
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, $count, , , $reply] = $result;

        // Feed 1 has 3 articles; limiting to 2 should return exactly 2
        $this->assertCount(2, $reply["content"]);
        $this->assertEquals(2, $count);
    }

    public function test_format_headlines_list_offset(): void {
        // Page 1: limit=2, offset=0
        $result1 = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            limit: 2,
            offset: 0,
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply1] = $result1;
        $ids_page1 = array_column($reply1["content"], "id");

        // Page 2: limit=2, offset=2
        $result2 = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            limit: 2,
            offset: 2,
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply2] = $result2;
        $ids_page2 = array_column($reply2["content"], "id");

        // Page 1 has 2 articles, page 2 has 1 (only article id=3 left)
        $this->assertCount(2, $reply1["content"]);
        $this->assertCount(1, $reply2["content"]);

        // No overlap between pages
        $overlap = array_intersect($ids_page1, $ids_page2);
        $this->assertEmpty($overlap);
    }

    public function test_format_headlines_list_empty_result(): void {
        // Feed 999 does not exist in the DB. _format_headlines_list sets
        // "Feed not found." but then overwrites it with the generic message
        // (the method doesn't short-circuit on invalid feed IDs).
        $result = $this->invokeFormatHeadlinesList(
            feed: 999,
            viewMode: "all",
        );

        /** @var array{content: string|array} $reply */
        [, , , , $reply] = $result;

        // Content is a message string (no articles to display)
        $this->assertIsString($reply["content"]);
    }

    public function test_format_headlines_list_empty_view_mode(): void {
        // Feed 1 (Hacker News) has no articles with view_mode='unread'
        // when all are already read — we catch them up first.
        Article::_catchup_by_id([1, 2], Article::CATCHUP_MODE_MARK_AS_READ, 1);

        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "unread",
        );

        /** @var array{content: string|array} $reply */
        [, , , , $reply] = $result;

        // When no articles match the view mode, content is a message string
        $this->assertIsString($reply["content"]);
        $this->assertStringContainsString("No unread articles found", $reply["content"]);
    }

    // ── Category view via _format_headlines_list ──

    public function test_format_headlines_list_cat_view(): void {
        // Category 1 = "Technology" (feeds 1, 2, 3)
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            catView: true,
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, $count, , , $reply] = $result;

        // Category Technology has 8 articles (3+3+2)
        $this->assertIsArray($reply["content"]);
        $this->assertEquals(8, count($reply["content"]));
        $this->assertEquals(8, $count);
    }

    public function test_format_headlines_list_cat_view_toolbar(): void {
        // Category 1 = "Technology"
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            catView: true,
        );

        /** @var array{toolbar: array} $reply */
        [, , , , $reply] = $result;

        // Toolbar title should be the category name
        $this->assertEquals("Technology", $reply["toolbar"]["title"]);
    }

    public function test_format_headlines_list_uncategorized(): void {
        // All seeded feeds belong to a category; uncategorized is empty.
        $result = $this->invokeFormatHeadlinesList(
            feed: Feeds::CATEGORY_UNCATEGORIZED,
            viewMode: "all",
            catView: true,
        );

        /** @var array{content: string|array} $reply */
        [, , , , $reply] = $result;

        // Empty category should return a message, not an empty array
        $this->assertIsString($reply["content"]);
    }

    // ── View mode filtering via _format_headlines_list ──

    public function test_format_headlines_list_view_mode_unread(): void {
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "unread",
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply] = $result;

        // Feed 1 has 2 unread articles (ids 1 and 2)
        $this->assertCount(2, $reply["content"]);

        foreach ($reply["content"] as $hl) {
            $this->assertTrue($hl["unread"], "Unread view should only return unread articles");
        }
    }

    public function test_format_headlines_list_view_mode_marked(): void {
        // Feed 1 has article 3 marked=true (from seed.sql)
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "marked",
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply] = $result;

        // Article 3 is the only marked article in feed 1
        $this->assertCount(1, $reply["content"]);
        $this->assertEquals(3, $reply["content"][0]["id"]);
        $this->assertTrue($reply["content"][0]["marked"]);
    }

    // ── Search via _format_headlines_list ──

    public function test_format_headlines_list_search(): void {
        // "rust" matches article 1 (Hacker News)
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            search: "rust",
        );

        /** @var array{content: array<int, mixed>} $reply */
        [, , , , $reply] = $result;

        // Should find at least article 1 which contains "Rust" in title/content
        $this->assertNotEmpty($reply["content"]);
    }

    public function test_format_headlines_list_search_no_match(): void {
        // A search term unlikely to match anything in feed 1
        $result = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            search: "xyznonexistent12345",
        );

        /** @var array{content: string|array} $reply */
        [, , , , $reply] = $result;

        // No match should return a message, not an empty array
        $this->assertIsString($reply["content"]);
    }

    public function test_format_headlines_list_search_disables_cache(): void {
        $result_no_search = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
        );

        $result_with_search = $this->invokeFormatHeadlinesList(
            feed: 1,
            viewMode: "all",
            search: "test",
        );

        // [3] is disable_cache
        [, , , $disableNoSearch, ] = $result_no_search;
        [, , , $disableWithSearch, ] = $result_with_search;

        $this->assertFalse($disableNoSearch, "Without search, cache should not be disabled");
        $this->assertTrue($disableWithSearch, "With search, cache should be disabled");
    }

    // ── materialized view naming ──

    /**
     * @return array<string> names of the viewfeed materialized views in the database
     */
    private function viewfeed_matviews(): array {
        $rows = Db::pdo()
            ->query("SELECT matviewname FROM pg_matviews WHERE matviewname LIKE 'ttrss_viewfeed_%' ORDER BY matviewname")
            ->fetchAll(PDO::FETCH_COLUMN);

        return is_array($rows) ? array_map('strval', $rows) : [];
    }

    private function drop_viewfeed_matviews(): void {
        foreach ($this->viewfeed_matviews() as $name) {
            Db::pdo()->query("DROP MATERIALIZED VIEW $name");
        }
    }

    /**
     * @param array<string, mixed> $params
     * @return array<int, mixed> headline rows of the query
     */
    private function headlines_rows(array $params): array {
        [$res] = Feeds::_get_headlines($params);
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    public function test_get_headlines_matview_name_fits_identifier_limit(): void {
        $this->drop_viewfeed_matviews();

        $this->headlines_rows([
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "all",
            "owner_uid" => 1,
        ]);

        $names = $this->viewfeed_matviews();
        $this->assertCount(1, $names, "expected exactly one materialized view");

        // PostgreSQL silently truncates identifiers longer than 63 bytes
        $this->assertLessThanOrEqual(63, strlen($names[0]), "matview name: {$names[0]}");
        // hex only: no session controlled text ends up in a SQL identifier
        $this->assertMatchesRegularExpression('/^ttrss_viewfeed_[0-9a-f]{40}$/', $names[0]);

        $this->drop_viewfeed_matviews();
    }

    public function test_get_headlines_uses_one_matview_per_order_by(): void {
        $this->drop_viewfeed_matviews();

        $base_params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "all",
            "owner_uid" => 1,
        ];

        // values Feeds::_order_to_override_query() produces
        $asc = $this->headlines_rows($base_params + ["override_order" => "updated"]);
        $desc = $this->headlines_rows($base_params + ["override_order" => "updated DESC"]);

        $this->assertNotEmpty($asc, "seed data should produce headlines");
        $this->assertNotEmpty($desc);

        $asc_updated = array_map('strval', array_column($asc, 'updated'));
        $sorted = $asc_updated;
        sort($sorted);
        $this->assertSame($sorted, $asc_updated, "override_order must be applied to the matview query");

        $desc_updated = array_map('strval', array_column($desc, 'updated'));
        $rsorted = $desc_updated;
        rsort($rsorted);
        $this->assertSame($rsorted, $desc_updated, "a second order_by must not reuse the first view");

        $names = $this->viewfeed_matviews();
        $this->assertCount(2, $names, "each order_by needs its own materialized view");

        $this->drop_viewfeed_matviews();
    }

    public function test_get_headlines_paginated_offset_reuses_the_matview(): void {
        $this->drop_viewfeed_matviews();

        $params = [
            "feed" => Feeds::FEED_ALL,
            "view_mode" => "all",
            "owner_uid" => 1,
            "limit" => 2,
        ];

        $first_page = $this->headlines_rows($params + ["offset" => 0]);
        $second_page = $this->headlines_rows($params + ["offset" => 2]);

        $this->assertCount(1, $this->viewfeed_matviews(), "offset must not create a second view");
        $this->assertNotEmpty($first_page);
        $this->assertNotEmpty($second_page);
        $this->assertNotEquals(array_column($first_page, 'id'), array_column($second_page, 'id'),
            "OFFSET must return different rows");

        $this->drop_viewfeed_matviews();
    }
}

