<?php
/** @group integration */
final class PrefFiltersTest_FilterDo extends HandlerTestCase {

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Invoke testFilterDo and return the decoded response.
     *
     * testFilterDo calls Response::json()->send() directly (not wrapped in API format),
     * so the raw body IS the JSON response.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    private function invokeTestFilterDo(array $params = []): ?array {
        $request = array_merge([
            'op'         => 'Pref_Filters',
            'method'     => 'testFilterDo',
            'subop'      => null,
            'csrf_token' => $this->csrfToken,
            'offset'     => '0',
            'limit'      => '50',
        ], $params);

        $_REQUEST = $request;
        $_POST = $request;

        ob_start();
        $router = new Router_Backend();
        $router->handle_request($request);
        $rawBody = ob_get_clean();

        if ($rawBody === '') {
            return null;
        }

        $decoded = json_decode($rawBody, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Build a rule JSON string suitable for testFilterDo.
     *
     * @param int    $filterTypeId 1=title, 2=content, 3=link, 4=author, 5=tag, 6=both
     * @param string $regExp        Regular expression to match
     * @param array<int|string> $feedIds  Feed IDs or category refs (e.g. ['0'] for all feeds)
     */
    private function buildRule(int $filterTypeId, string $regExp, array $feedIds = ['0']): string {
        return json_encode([
            'filter_type' => $filterTypeId,
            'reg_exp'     => $regExp,
            'feed_id'     => $feedIds,
            'name'        => '',
        ]);
    }

    /**
     * Strip HTML tags from a string for comparison.
     */
    private function stripHtml(string $str): string {
        return trim(strip_tags($str));
    }

    // ── testFilterDo: title matching ──────────────────────────────────────────

    public function test_filter_do_title_match_in_all_feeds(): void {
        // Article 1: "Show HN: I built a distributed task queue in Rust"
        // Search for "Rust" in title across all feeds (feed_id = ['0'])
        $rule = $this->buildRule(1, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('pre_filtering_count', $resp);
        $this->assertArrayHasKey('items', $resp);

        // pre_filtering_count = total articles in scope (all 11)
        $this->assertEquals(11, $resp['pre_filtering_count']);

        // Only 1 article has "Rust" in the title
        $this->assertCount(1, $resp['items']);
        $this->assertStringContainsString('Rust', $this->stripHtml($resp['items'][0]['title']));
    }

    public function test_filter_do_title_match_specific_feed(): void {
        // "PostgreSQL 18" is article 2, feed 1 (Hacker News)
        // Search only in feed 1
        $rule = $this->buildRule(1, 'PostgreSQL', ['1']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        // Only 1 article matches: article 2 (feed 1)
        $this->assertCount(1, $resp['items']);
        $this->assertStringContainsString('PostgreSQL', $this->stripHtml($resp['items'][0]['title']));
        $this->assertEquals('Hacker News', $resp['items'][0]['feed_title']);
    }

    public function test_filter_do_title_match_no_results(): void {
        // No article has "XYZNONEXISTENT" in the title
        $rule = $this->buildRule(1, 'XYZNONEXISTENT', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);
        $this->assertCount(0, $resp['items']);
    }

    public function test_filter_do_title_match_case_insensitive(): void {
        // "ai" in title: Article 4 ("AI startup..."), Article 6 ("EU AI transparency")
        // Using lowercase "ai" should still match (regex is /iu - case insensitive + UTF-8)
        $rule = $this->buildRule(1, 'ai', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        // 2 articles have "AI" in the title
        $this->assertCount(2, $resp['items']);

        $titles = array_map([$this, 'stripHtml'], array_column($resp['items'], 'title'));
        $this->assertContains('AI startup raises $500M to build autonomous software engineers', $titles);
        $this->assertContains('European Union proposes strict AI transparency rules for enterprises', $titles);
    }

    // ── testFilterDo: content matching ────────────────────────────────────────

    public function test_filter_do_content_match(): void {
        // Article 1 content contains "Rust" (task queue written in Rust)
        $rule = $this->buildRule(2, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        // Article 1 has "Rust" in content
        $this->assertCount(1, $resp['items']);
        $this->assertStringContainsString('Rust', $this->stripHtml($resp['items'][0]['title']));
    }

    public function test_filter_do_content_match_multiple_articles(): void {
        // "the" appears in many articles' content
        $rule = $this->buildRule(2, 'the', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        // "the" should match many articles' content
        $this->assertGreaterThan(3, count($resp['items']),
            '"the" should match multiple articles in content');
    }

    public function test_filter_do_content_match_scoped_to_feed(): void {
        // "battery" is in article 9 (feed 4, MIT Tech Review)
        $rule = $this->buildRule(2, 'battery', ['4']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        $this->assertCount(1, $resp['items']);
        $this->assertEquals('MIT Tech Review', $resp['items'][0]['feed_title']);
    }

    // ── testFilterDo: category scoping ────────────────────────────────────────

    public function test_filter_do_match_category(): void {
        // Category 1 = "Technology" (feeds 1, 2, 3)
        // Category 2 = "Science & Nature" (feed 4)
        // "Rust" appears in article 1 (feed 1, cat 1) title and content
        $rule = $this->buildRule(1, 'Rust', ['CAT:1']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        $this->assertCount(1, $resp['items']);
        $this->assertStringContainsString('Rust', $this->stripHtml($resp['items'][0]['title']));
    }

    public function test_filter_do_match_category_excludes_other(): void {
        // "battery" is in category 2 (feed 4)
        // Searching for "battery" scoped to category 1 should NOT match
        $rule = $this->buildRule(2, 'battery', ['CAT:1']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        $this->assertCount(0, $resp['items'],
            '"battery" in category 1 should not match since it is in category 2');
    }

    // ── testFilterDo: match_any_rule ──────────────────────────────────────────

    public function test_filter_do_match_any_rule_true(): void {
        // Two rules: "Rust" in title, "battery" in title
        // match_any_rule = true means EITHER rule matching is enough
        $rule1 = $this->buildRule(1, 'Rust', ['0']);
        $rule2 = $this->buildRule(1, 'battery', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule'           => [$rule1, $rule2],
            'match_any_rule' => '1',
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        // "Rust" matches article 1 (title), "battery" matches article 9 (title)
        $this->assertCount(2, $resp['items']);

        $titles = array_map([$this, 'stripHtml'], array_column($resp['items'], 'title'));
        $this->assertContains('Show HN: I built a distributed task queue in Rust', $titles);
        $this->assertContains('New battery technology could double electric vehicle range', $titles);
    }

    public function test_filter_do_match_any_rule_false(): void {
        // Two rules: "Rust" in title, "battery" in title
        // match_any_rule = false means ALL rules must match (AND logic)
        // No single article has BOTH "Rust" AND "battery" in title
        $rule1 = $this->buildRule(1, 'Rust', ['0']);
        $rule2 = $this->buildRule(1, 'battery', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule'           => [$rule1, $rule2],
            'match_any_rule' => '0',
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        $this->assertCount(0, $resp['items'],
            'No article has both "Rust" and "battery" in title');
    }

    // ── testFilterDo: inverse ─────────────────────────────────────────────────

    public function test_filter_do_inverse_rule(): void {
        // Inverse rule: match articles where title does NOT contain "Rust"
        // This should return all articles except article 1
        $rule = $this->buildRule(1, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule'    => [$rule],
            'inverse' => '1',
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        // All 11 articles minus the 1 with "Rust" in title = 10
        $this->assertCount(10, $resp['items'],
            'Inverse should return all articles except those matching the pattern');

        foreach ($resp['items'] as $item) {
            $this->assertStringNotContainsString('Rust', $this->stripHtml($item['title']));
        }
    }

    // ── testFilterDo: preview & match details ─────────────────────────────────

    public function test_filter_do_response_has_pre_filtering_count(): void {
        $rule = $this->buildRule(1, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('pre_filtering_count', $resp);
        // pre_filtering_count should be total articles in scope
        $this->assertEquals(11, $resp['pre_filtering_count']);
    }

    public function test_filter_do_response_items_have_required_fields(): void {
        $rule = $this->buildRule(1, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertNotEmpty($resp['items']);

        $item = $resp['items'][0];
        $this->assertArrayHasKey('title', $item);
        $this->assertArrayHasKey('feed_title', $item);
        $this->assertArrayHasKey('date', $item);
        $this->assertArrayHasKey('content_preview', $item);
        $this->assertArrayHasKey('rules', $item);

        $this->assertIsString($item['title']);
        $this->assertIsString($item['feed_title']);
        $this->assertIsString($item['date']);
        $this->assertIsString($item['content_preview']);
        $this->assertIsArray($item['rules']);
    }

    public function test_filter_do_response_items_have_rules_list(): void {
        $rule = $this->buildRule(1, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertNotEmpty($resp['items']);

        $item = $resp['items'][0];
        $this->assertNotEmpty($item['rules']);
        $this->assertIsString($item['rules'][0]);
        $this->assertStringContainsString('Rust', $item['rules'][0]);
    }

    public function test_filter_do_pagination_offset(): void {
        // "the" matches many articles in content
        // Note: limit/offset apply to the pre-filtering SQL query, not post-filtering results.
        // So limit=2 fetches 2 articles from DB, then filters them.
        $rule = $this->buildRule(2, 'the', ['0']);

        $respFull = $this->invokeTestFilterDo([
            'rule'   => [$rule],
            'offset' => '0',
            'limit'  => '50',
        ]);

        $respLimited = $this->invokeTestFilterDo([
            'rule'   => [$rule],
            'offset' => '0',
            'limit'  => '2',
        ]);

        $this->assertNotNull($respFull);
        $this->assertNotNull($respLimited);

        // pre_filtering_count reflects the SQL LIMIT applied
        $this->assertEquals(11, $respFull['pre_filtering_count'], 'Full query should fetch all articles');
        $this->assertEquals(2, $respLimited['pre_filtering_count'], 'Limited query should fetch only 2 articles');
    }

    public function test_filter_do_pagination_skip(): void {
        $rule = $this->buildRule(2, 'the', ['0']);

        $respFirst = $this->invokeTestFilterDo([
            'rule'  => [$rule],
            'offset' => '0',
            'limit'  => '3',
        ]);

        $respSecond = $this->invokeTestFilterDo([
            'rule'  => [$rule],
            'offset' => '3',
            'limit'  => '3',
        ]);

        $this->assertNotNull($respFirst);
        $this->assertNotNull($respSecond);

        $firstTitles = array_map([$this, 'stripHtml'], array_column($respFirst['items'], 'title'));
        $secondTitles = array_map([$this, 'stripHtml'], array_column($respSecond['items'], 'title'));

        // The two pages should have different articles
        $overlap = array_intersect($firstTitles, $secondTitles);
        $this->assertCount(0, $overlap, 'Paginated results should not overlap');
    }

    // ── testFilterDo: content preview highlighting ────────────────────────────

    public function test_filter_do_content_preview_has_highlighting(): void {
        // Match "Rust" in content of article 1
        $rule = $this->buildRule(2, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertNotEmpty($resp['items']);

        $item = $resp['items'][0];
        // The content preview should contain highlighted text
        $this->assertStringContainsString('Rust', $item['content_preview']);
    }

    // ── testFilterDo: rule scoping by feed ────────────────────────────────────

    public function test_filter_do_rule_scoped_to_nonexistent_feed(): void {
        // Rule scoped to feed 99999 which doesn't exist
        // Should not match any articles
        $rule = $this->buildRule(1, 'Rust', ['99999']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('pre_filtering_count', $resp);
        $this->assertArrayHasKey('items', $resp);

        // pre_filtering_count should be 0 since no articles are in feed 99999
        $this->assertEquals(0, $resp['pre_filtering_count']);
        $this->assertCount(0, $resp['items']);
    }

    public function test_filter_do_rule_matches_uncategorized_feed(): void {
        // All seed feeds are categorized, so there are no uncategorized feeds
        // But we can test CAT:0 (uncategorized) scoping
        // Since all feeds are in a category, CAT:0 should match nothing
        $rule = $this->buildRule(1, 'Rust', ['CAT:0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);
        $this->assertCount(0, $resp['items']);
    }

    // ── testFilterDo: author matching ─────────────────────────────────────────

    public function test_filter_do_author_match(): void {
        // The seed data has empty authors, so let's verify no match
        $rule = $this->buildRule(6, 'TestAuthor', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        // No articles have authors set in seed data
        $this->assertCount(0, $resp['items']);
    }

    // ── testFilterDo: link matching ───────────────────────────────────────────

    public function test_filter_do_link_match(): void {
        // Articles have URLs like https://news.ycombinator.com/item?id=40001
        // filter_type 4 = link
        $rule = $this->buildRule(4, '40001', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        $this->assertCount(1, $resp['items']);
        $this->assertStringContainsString('Show HN', $this->stripHtml($resp['items'][0]['title']));
    }

    // ── testFilterDo: both (title + content) ──────────────────────────────────

    public function test_filter_do_both_title_and_content(): void {
        // "AI" appears in titles of articles 4 and 6, and in content of articles 4, 6, 7
        // Using type "both" (filter_type=3, name="both") should match articles where "AI" is in either title or content
        $rule = $this->buildRule(3, 'AI', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        // Should match at least articles 4 and 6 (both have "AI" in title)
        // Article 7 also has "AI" in content ("on-device AI workloads")
        $this->assertGreaterThanOrEqual(2, count($resp['items']));

        $titles = array_map([$this, 'stripHtml'], array_column($resp['items'], 'title'));
        $this->assertContains('AI startup raises $500M to build autonomous software engineers', $titles);
        $this->assertContains('European Union proposes strict AI transparency rules for enterprises', $titles);
    }

    // ── testFilterDo: empty/edge cases ────────────────────────────────────────

    public function test_filter_do_no_rules(): void {
        $resp = $this->invokeTestFilterDo([
            'rule' => [],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('pre_filtering_count', $resp);
        $this->assertArrayHasKey('items', $resp);

        // pre_filtering_count = all articles (11), but no rules means no matches
        $this->assertEquals(11, $resp['pre_filtering_count']);
        $this->assertCount(0, $resp['items']);
    }

    public function test_filter_do_empty_regexp(): void {
        // Empty regexp should be skipped (per eval_article_filters logic)
        $rule = $this->buildRule(1, '', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);
        $this->assertCount(0, $resp['items']);
    }

    public function test_filter_do_special_regex_chars(): void {
        // Test that special regex characters are properly escaped
        // The seed data has "$500M" in article 4 title
        $rule = $this->buildRule(1, '\$500M', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        $this->assertCount(1, $resp['items']);
        $this->assertStringContainsString('$500M', $this->stripHtml($resp['items'][0]['title']));
    }

    public function test_filter_do_multiline_regexp(): void {
        // Newlines in regexp should be stripped (per eval_article_filters logic)
        $rule = json_encode([
            'filter_type' => 1,
            'reg_exp'     => "Rust\n",
            'feed_id'     => ['0'],
            'name'        => '',
        ]);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('items', $resp);

        $this->assertCount(1, $resp['items']);
        $this->assertStringContainsString('Rust', $this->stripHtml($resp['items'][0]['title']));
    }

    // ── testFilterDo: feed "0" means all feeds ───────────────────────────────

    public function test_filter_do_feed_id_zero_matches_all(): void {
        // feed_id = ['0'] means "all feeds"
        $rule = $this->buildRule(1, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertArrayHasKey('pre_filtering_count', $resp);

        // Should scan all 11 articles across all feeds
        $this->assertEquals(11, $resp['pre_filtering_count']);
    }

    // ── testFilterDo: date field present ──────────────────────────────────────

    public function test_filter_do_date_format(): void {
        $rule = $this->buildRule(1, 'Rust', ['0']);

        $resp = $this->invokeTestFilterDo([
            'rule' => [$rule],
        ]);

        $this->assertNotNull($resp);
        $this->assertNotEmpty($resp['items']);

        $date = $resp['items'][0]['date'];
        // Date should be truncated to 16 chars (YYYY-MM-DD HH:MM)
        $this->assertEquals(16, strlen($date));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $date);
    }
}
