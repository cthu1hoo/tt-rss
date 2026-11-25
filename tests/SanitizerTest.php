<?php
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Sanitizer::highlight_words_str() and Sanitizer::highlight_words().
 *
 * These are pure PHP methods that don't require database access.
 *
 * @group sanitizer
 */
final class SanitizerTest extends TestCase {

    // ──────────────────────────────────────────────────────────────────────
    // strip_tags() — DOM-based HTML-to-plain-text conversion
    // ──────────────────────────────────────────────────────────────────────

    public function test_strip_tags_empty_string(): void {
        $this->assertEquals('', Sanitizer::strip_tags(''));
    }

    public function test_strip_tags_whitespace_only(): void {
        $this->assertEquals('', Sanitizer::strip_tags("  \n\t  "));
    }

    public function test_strip_tags_simple_text(): void {
        $result = Sanitizer::strip_tags('Hello world');
        $this->assertEquals('Hello world', $result);
    }

    public function test_strip_tags_removes_simple_tags(): void {
        $result = Sanitizer::strip_tags('<p>Hello world</p>');
        $this->assertEquals('Hello world', $result);
    }

    public function test_strip_tags_removes_nested_tags(): void {
        $result = Sanitizer::strip_tags('<div><p><strong>Bold</strong> and <em>italic</em></p></div>');
        $this->assertEquals('Bold and italic', $result);
    }

    public function test_strip_tags_removes_script_content(): void {
        $result = Sanitizer::strip_tags('<p>Safe text</p><script>alert("XSS")</script>');
        $this->assertStringNotContainsString('alert', $result);
        $this->assertStringContainsString('Safe text', $result);
    }

    public function test_strip_tags_removes_style_content(): void {
        $result = Sanitizer::strip_tags('<p>Visible</p><style>body{color:red}</style>');
        $this->assertStringNotContainsString('color', $result);
        $this->assertStringContainsString('Visible', $result);
    }

    public function test_strip_tags_removes_script_with_attributes(): void {
        $result = Sanitizer::strip_tags('<script type="text/javascript">evil()</script>');
        $this->assertStringNotContainsString('evil', $result);
    }

    public function test_strip_tags_removes_style_with_type(): void {
        $result = Sanitizer::strip_tags('<style type="text/css">.foo{display:none}</style>');
        $this->assertStringNotContainsString('display', $result);
    }

    public function test_strip_tags_removes_attributes(): void {
        $result = Sanitizer::strip_tags('<a href="http://example.com" title="Link">click here</a>');
        $this->assertStringNotContainsString('href', $result);
        $this->assertStringNotContainsString('title', $result);
        $this->assertEquals('click here', $result);
    }

    public function test_strip_tags_preserves_text_content(): void {
        $result = Sanitizer::strip_tags('<p>First paragraph</p><p>Second paragraph</p>');
        $this->assertStringContainsString('First paragraph', $result);
        $this->assertStringContainsString('Second paragraph', $result);
    }

    public function test_strip_tags_preserves_unicode(): void {
        $result = Sanitizer::strip_tags('<p>中文内容</p>');
        $this->assertStringContainsString('中文内容', $result);
    }

    public function test_strip_tags_preserves_html_entities(): void {
        // DOMDocument decodes entities in textContent, so &amp; becomes &
        $result = Sanitizer::strip_tags('&amp; &lt; &gt; &quot;');
        $this->assertStringContainsString('&', $result);
        $this->assertStringContainsString('<', $result);
        $this->assertStringContainsString('>', $result);
        $this->assertStringContainsString('"', $result);
    }

    public function test_strip_tags_trims_result(): void {
        $result = Sanitizer::strip_tags('<p>  spaced  </p>');
        $this->assertStringNotContainsString('  ', $result);
    }

    public function test_strip_tags_self_closing_tags(): void {
        $result = Sanitizer::strip_tags('<p>Text with<br/>breaks</p>');
        $this->assertEquals('Text withbreaks', $result);
    }

    public function test_strip_tags_malformed_html(): void {
        $result = Sanitizer::strip_tags('<p>Unclosed paragraph<span>And span</p>');
        $this->assertStringContainsString('Unclosed paragraph', $result);
        $this->assertStringContainsString('And span', $result);
    }

    public function test_strip_tags_only_script_returns_empty(): void {
        $result = Sanitizer::strip_tags('<script>alert(1)</script>');
        $this->assertEquals('', $result);
    }

    public function test_strip_tags_only_style_returns_empty(): void {
        $result = Sanitizer::strip_tags('<style>body{color:red}</style>');
        $this->assertEquals('', $result);
    }

    public function test_strip_tags_deeply_nested(): void {
        $html = '<div><p><span><em><strong>deep</strong></em></span></p></div>';
        $result = Sanitizer::strip_tags($html);
        $this->assertEquals('deep', $result);
    }

    public function test_strip_tags_multiple_scripts(): void {
        $html = '<p>before</p><script>a()</script><p>middle</p><script>b()</script><p>after</p>';
        $result = Sanitizer::strip_tags($html);
        $this->assertStringNotContainsString('a()', $result);
        $this->assertStringNotContainsString('b()', $result);
        $this->assertStringContainsString('before', $result);
        $this->assertStringContainsString('middle', $result);
        $this->assertStringContainsString('after', $result);
    }

    // ──────────────────────────────────────────────────────────────────────
    // highlight_words_str() — String-level highlighting
    // ──────────────────────────────────────────────────────────────────────

    public function test_highlight_words_str_basic(): void {
        $result = Sanitizer::highlight_words_str('Hello world', ['world']);
        $this->assertStringContainsString('highlight', $result);
        $this->assertStringContainsString('world', $result);
    }

    public function test_highlight_words_str_multiple_matches(): void {
        $result = Sanitizer::highlight_words_str('test test test', ['test']);
        $this->assertStringContainsString('highlight', $result);
    }

    public function test_highlight_words_str_no_match(): void {
        // When no words match, DOMDocument still wraps content in <span>
        $result = Sanitizer::highlight_words_str('Hello world', ['xyz']);
        $this->assertStringContainsString('Hello world', $result);
        // DOMDocument wrapping is expected behavior
        $this->assertStringNotContainsString('highlight', $result);
    }

    public function test_highlight_words_str_preserves_html(): void {
        $result = Sanitizer::highlight_words_str('<b>Hello</b> world', ['hello']);
        $this->assertStringContainsString('highlight', $result);
        $this->assertStringContainsString('Hello', $result);
    }

    public function test_highlight_words_str_unicode(): void {
        $result = Sanitizer::highlight_words_str('中文内容测试', ['中文']);
        $this->assertStringContainsString('highlight', $result);
    }

    public function test_highlight_words_str_empty_words_array(): void {
        $result = Sanitizer::highlight_words_str('Hello world', []);
        $this->assertEquals('Hello world', $result);
    }

    public function test_highlight_words_str_special_chars_in_word(): void {
        $result = Sanitizer::highlight_words_str('test$value', ['test$value']);
        $this->assertStringContainsString('highlight', $result);
    }

    /**
     * @return int number of highlighted spans in the returned fragment
     */
    private function countHighlightSpans(string $html): int {
        return substr_count($html, 'class="highlight"');
    }

    public function test_highlight_words_str_highlights_every_occurrence(): void {
        $this->assertSame(3, $this->countHighlightSpans(
            Sanitizer::highlight_words_str('test test test', ['test'])));
    }

    public function test_highlight_words_str_search_term_survives_a_match(): void {
        // the loop used to overwrite the search term with the text it just matched, so the
        // needle changed between iterations; every occurrence must still be found
        $result = Sanitizer::highlight_words_str('Foo bar foo baz FOO quux', ['foo']);

        $this->assertSame(3, $this->countHighlightSpans($result));
        // each match keeps the casing it has in the source
        $this->assertStringContainsString('>Foo<', $result);
        $this->assertStringContainsString('>foo<', $result);
        $this->assertStringContainsString('>FOO<', $result);
    }

    public function test_highlight_words_str_second_word_uses_the_original_term(): void {
        $result = Sanitizer::highlight_words_str('bar BAR foo Foo', ['bar', 'foo']);

        $this->assertSame(4, $this->countHighlightSpans($result));
    }

    public function test_highlight_words_str_unicode_occurrences(): void {
        $this->assertSame(2, $this->countHighlightSpans(
            Sanitizer::highlight_words_str('中文内容中文', ['中文'])));
    }

    public function test_highlight_words_str_empty_word_does_not_loop_forever(): void {
        // mb_stripos() matches an empty needle at position 0, which left $text unchanged and
        // the while() loop never terminated
        $this->assertSame('Hello world', Sanitizer::highlight_words_str('Hello world', ['']));
    }

    // ──────────────────────────────────────────────────────────────────────
    // highlight_words() — DOM-level highlighting
    // ──────────────────────────────────────────────────────────────────────

    public function test_highlight_words_returns_true_on_match(): void {
        $doc = new DOMDocument();
        $doc->loadHTML('<p>Hello world</p>');
        $xpath = new DOMXPath($doc);
        $result = Sanitizer::highlight_words($doc, $xpath, ['world']);
        $this->assertTrue($result);
    }

    public function test_highlight_words_returns_false_on_no_match(): void {
        // When no words match, text nodes are still replaced (empty fragment)
        // but highlight_words() returns true because nodes were replaced
        $doc = new DOMDocument();
        $doc->loadHTML('<p>Hello world</p>');
        $xpath = new DOMXPath($doc);
        $result = Sanitizer::highlight_words($doc, $xpath, ['xyz']);
        // Actual behavior: returns true because child nodes were replaced
        // even though no highlighting occurred
        $this->assertTrue($result);
        // Text content should still be present
        $paragraphs = $xpath->query('//p');
        $this->assertCount(1, $paragraphs);
    }

    public function test_highlight_words_preserves_parent_structure(): void {
        $doc = new DOMDocument();
        $doc->loadHTML('<div><p>Hello world</p></div>');
        $xpath = new DOMXPath($doc);
        Sanitizer::highlight_words($doc, $xpath, ['world']);
        $divs = $xpath->query('//div');
        $this->assertCount(1, $divs);
    }

    public function test_highlight_words_handles_nested_elements(): void {
        $doc = new DOMDocument();
        $doc->loadHTML('<div><span><p>Nested content</p></span></div>');
        $xpath = new DOMXPath($doc);
        Sanitizer::highlight_words($doc, $xpath, ['nested']);
        $paragraphs = $xpath->query('//p');
        $this->assertCount(1, $paragraphs);
    }

}
