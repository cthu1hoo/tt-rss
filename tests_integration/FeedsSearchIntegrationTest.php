<?php
/** @group integration */
final class FeedsSearchIntegrationTest extends DbTestCase {

    protected function setUp(): void {
        parent::setUp();

        // Ensure ALL articles are considered "fresh" regardless of when tests run.
        // Default FRESH_ARTICLE_MAX_AGE is 24 hours; seed data articles may be old.
        Prefs::set(Prefs::FRESH_ARTICLE_MAX_AGE, 999999, 1, null);
    }

    // ── Feeds::_search_to_sql ──

    public function test_search_to_sql_plain_text(): void {
        [$query, $words] = Feeds::_search_to_sql('hello world', '', 1, null, new Request());

        $this->assertStringContainsString('to_tsquery', $query);
        $this->assertStringContainsString('hello', $query);
        $this->assertStringContainsString('world', $query);
        $this->assertEquals(['hello', 'world'], $words);
    }

    public function test_search_to_sql_phrase(): void {
        // Phrases in quotes become tsquery with <-> operator
        [$query, $words] = Feeds::_search_to_sql('"hello world"', '', 1, null, new Request());

        $this->assertStringContainsString('hello', $query);
        $this->assertStringContainsString('world', $query);
        $this->assertEquals(['(hello <-> world)'], $words);
    }

    public function test_search_to_sql_title_keyword(): void {
        [$query, $words] = Feeds::_search_to_sql('title:rust', '', 1, null, new Request());

        $this->assertStringContainsString('LOWER(ttrss_entries.title)', $query);
        $this->assertStringContainsString('%rust%', $query);
        $this->assertEmpty($words, "Keyword with value should not add to search_words");
    }

    public function test_search_to_sql_negation(): void {
        [$query, $words] = Feeds::_search_to_sql('-star:true', '', 1, null, new Request());

        $this->assertStringContainsString('NOT', $query);
        $this->assertStringContainsString('marked = true', $query);
        $this->assertEmpty($words);
    }

    public function test_search_to_sql_star_without_value(): void {
        // "star" with no value falls back to title+content search
        [$query, $words] = Feeds::_search_to_sql('star', '', 1, null, new Request());

        $this->assertStringContainsString('ttrss_entries.title', $query);
        $this->assertStringContainsString('ttrss_entries.content', $query);
        $this->assertContains('star', $words);
    }

    public function test_search_to_sql_date_filter(): void {
        [$query, $words] = Feeds::_search_to_sql('@2026-05-25', '', 1, null, new Request());

        $this->assertStringContainsString('SUBSTRING_FOR_DATE(updated', $query);
        $this->assertStringContainsString('2026-05-25', $query);
    }
}
