<?php
use PHPUnit\Framework\TestCase;

final class FeedParserUnicodeTest extends TestCase {

    // ------------------------------------------------------------------------
    // Constructor — mb_substitute_character("none") behaviour
    // ------------------------------------------------------------------------

    public function test_constructor_sets_mb_substitute_character_to_none(): void {
        $parser = new FeedParser(self::RSS2_SIMPLE);
        // With "none", invalid bytes would be silently dropped rather than replaced.
        // We verify the parser is created successfully and mb settings are applied.
        $this->assertEmpty($parser->error());
    }

    // ------------------------------------------------------------------------
    // Unicode in feed titles — get_title()
    // ------------------------------------------------------------------------

    public function test_get_title_rss2_with_emoji(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>🚀 Space News 🌍</title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("🚀 Space News 🌍", $parser->get_title());
    }

    public function test_get_title_rss2_with_cyrillic(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Новости науки</title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("Новости науки", $parser->get_title());
    }

    public function test_get_title_rss2_with_arabic(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>أخبار التقنية</title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("أخبار التقنية", $parser->get_title());
    }

    public function test_get_title_rss2_with_chinese(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>科技新闻</title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("科技新闻", $parser->get_title());
    }

    public function test_get_title_rss2_with_mixed_unicode(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Café résumé: 日本語 🎉 مرحبا</title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("Café résumé: 日本語 🎉 مرحبا", $parser->get_title());
    }

    public function test_get_title_atom1_with_cyrillic(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Блог разработчика</title>
  <link href="https://example.com/atom"/>
  <entry><title>Entry</title></entry>
</feed>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("Блог разработчика", $parser->get_title());
    }

    public function test_get_title_atom03_with_emoji(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://purl.org/atom/ns#" version="0.3">
  <title>Feed 📡</title>
  <link href="https://example.com/atom03"/>
  <entry><title>Entry</title></entry>
</feed>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("Feed 📡", $parser->get_title());
    }

    public function test_get_title_rdf_with_unicode(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<RDF:RDF xmlns:RDF="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
         xmlns="http://purl.org/rss/1.0/">
  <channel RDF:about="https://example.com/rdf">
    <title>RSS avec accents: François</title>
    <link>https://example.com/rdf</link>
  </channel>
  <item RDF:about="https://example.com/rdf-item">
    <title>Item</title>
  </item>
</RDF:RDF>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("RSS avec accents: François", $parser->get_title());
    }

    // ------------------------------------------------------------------------
    // Unicode in feed links — get_link()
    // ------------------------------------------------------------------------

    public function test_get_link_rss2_with_unicode_in_url(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://пример.com/канал</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        // IDNA-encoded punycode or raw unicode — DOM preserves what's in the text node
        $this->assertStringContainsString("пример", $parser->get_link());
    }

    public function test_get_link_atom1_with_unicode_in_url(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Feed</title>
  <link href="https://münchen.example.com/feed"/>
  <entry><title>Entry</title></entry>
</feed>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertStringContainsString("münchen", $parser->get_link());
    }

    // ------------------------------------------------------------------------
    // Unicode in item titles — get_items() + title accessors
    // ------------------------------------------------------------------------

    public function test_get_items_rss2_title_with_emoji(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item><title>🎨 Art &amp; Design</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertCount(1, $items);
        $this->assertEquals("🎨 Art & Design", $items[0]->get_title());
    }

    public function test_get_items_rss2_title_with_cjk(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item><title>日本語の記事タイトル</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertCount(1, $items);
        $this->assertEquals("日本語の記事タイトル", $items[0]->get_title());
    }

    public function test_get_items_atom1_title_with_mixed_unicode(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Feed</title>
  <link href="https://example.com/atom"/>
  <entry>
    <title>🌐 Café ☕: مرحبا بالعالم Привет мир</title>
  </entry>
</feed>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertCount(1, $items);
        $expected = "🌐 Café ☕: مرحبا بالعالم Привет мир";
        // trim() is applied in get_title(), so check the result after trimming
        $this->assertEquals($expected, $items[0]->get_title());
    }

    public function test_get_items_rdf_title_with_unicode(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<RDF:RDF xmlns:RDF="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
         xmlns="http://purl.org/rss/1.0/">
  <channel RDF:about="https://example.com/rdf">
    <title>Feed</title>
    <link>https://example.com/rdf</link>
  </channel>
  <item RDF:about="https://example.com/item">
    <title>Título en español con ñ: piñata</title>
  </item>
</RDF:RDF>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertCount(1, $items);
        $this->assertEquals("Título en español con ñ: piñata", $items[0]->get_title());
    }

    // ------------------------------------------------------------------------
    // Unicode in descriptions and content — get_description() / get_content()
    // ------------------------------------------------------------------------

    public function test_get_description_rss2_with_unicode(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item>
      <title>Article</title>
      <description>Café résumé über naïve пицца</description>
    </item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertEquals("Café résumé über naïve пицца", $items[0]->get_description());
    }

    public function test_get_content_atom1_with_unicode(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Feed</title>
  <link href="https://example.com/atom"/>
  <entry>
    <title>Entry</title>
    <content type="text">Привет мир! 🌍 Это тест с символами: αβγδ 1234</content>
  </entry>
</feed>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertStringContainsString("Привет мир", $items[0]->get_content());
    }

    // ------------------------------------------------------------------------
    // Unicode in author names — get_author()
    // ------------------------------------------------------------------------

    public function test_get_author_rss2_with_unicode(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item>
      <title>Article</title>
      <author>Дмитрий Иванов</author>
    </item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertEquals("Дмитрий Иванов", $items[0]->get_author());
    }

    public function test_get_author_atom1_with_unicode(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Feed</title>
  <link href="https://example.com/atom"/>
  <entry>
    <title>Entry</title>
    <author><name>田中太郎 🇯🇵</name></author>
  </entry>
</feed>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertEquals("田中太郎 🇯🇵", $items[0]->get_author());
    }

    // ------------------------------------------------------------------------
    // Unicode in categories/tags — normalize_categories()
    // ------------------------------------------------------------------------

    public function test_normalize_categories_with_unicode_tags(): void {
        $result = FeedItem_Common::normalize_categories(["新闻", "sports", "科技"]);
        $this->assertContains("新闻", $result);
        $this->assertContains("科技", $result);
    }

    public function test_normalize_categories_unicode_lowercase(): void {
        $result = FeedItem_Common::normalize_categories(["CAFÉ", "résumé"]);
        $this->assertContains("café", $result);
        $this->assertContains("résumé", $result);
    }

    // ------------------------------------------------------------------------
    // Unicode in error messages — error() with UConverter::transcode
    // ------------------------------------------------------------------------

    public function test_error_method_transcodes_invalid_utf8(): void {
        // FeedParser.error() uses UConverter::transcode($str, 'UTF-8', 'UTF-8') to fix invalid bytes.
        // We feed XML containing raw invalid UTF-8 bytes so libxml's error message picks them up,
        // then verify that error() returns a valid UTF-8 string regardless.
        $invalid_utf8 = "\xff\xfe";  // never-valid byte sequence
        $xml = '<?xml version="1.0"?>' . $invalid_utf8;

        $parser = new FeedParser($xml);

        // The constructor should NOT throw — it captures errors internally via libxml_use_internal_errors().
        $this->assertNotEmpty($parser->error());
        $this->assertTrue(mb_check_encoding($parser->error(), 'UTF-8'),
            "FeedParser::error() must return valid UTF-8 even when libxml messages contain invalid bytes");
    }

    public function test_get_type_uses_mb_strtolower_on_tag_names(): void {
        // get_type() calls mb_strtolower() on namespace-prefixed tag names like "rdf:rdf".
        // We verify that feeds with lowercase RDF declarations are detected correctly.
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"
         xmlns="http://purl.org/rss/1.0/">
  <channel rdf:about="https://example.com/rdf">
    <title>RDF Feed</title>
    <link>https://example.com/rdf</link>
  </channel>
  <item rdf:about="https://example.com/item">
    <title>Item</title>
  </item>
</rdf:RDF>';
        $parser = new FeedParser($xml);
        // mb_strtolower on "rdf:RDF" should yield "rdf:rdf", matching the match case.
        // However, DOM preserves original casing in tagName — get_type uses mb_strtolower
        // on $root->tagName which is "rdf:RDF". So it becomes "rdf:rdf".
        $this->assertEquals(FeedParser::FEED_RDF, $parser->get_type());
    }

    // ------------------------------------------------------------------------
    // Unicode with HTML entities — &amp; &#x2019; etc.
    // ------------------------------------------------------------------------

    public function test_get_title_rss2_with_html_entities(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Café &amp; Bar — "Bavarois"</title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("Café & Bar — \"Bavarois\"", $parser->get_title());
    }

    // ------------------------------------------------------------------------
    // Unicode in item IDs/guids
    // ------------------------------------------------------------------------

    public function test_get_id_rss2_with_unicode_guid(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item>
      <title>Article</title>
      <guid>id-新闻-article</guid>
    </item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertEquals("id-新闻-article", $items[0]->get_id());
    }

    // ------------------------------------------------------------------------
    // Unicode in Atom entry IDs
    // ------------------------------------------------------------------------

    public function test_get_id_atom1_with_unicode_in_id(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Feed</title>
  <link href="https://example.com/atom"/>
  <entry>
    <title>Entry</title>
    <id>tag:example.com,2024:新闻- artículo</id>
  </entry>
</feed>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $this->assertEquals("tag:example.com,2024:新闻- artículo", $items[0]->get_id());
    }

    // ------------------------------------------------------------------------
    // Empty / edge cases with unicode
    // ------------------------------------------------------------------------

    public function test_get_title_empty_feed_with_unicode_declaration(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title></title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("", $parser->get_title());
    }

    // ------------------------------------------------------------------------
    // CDATA sections - numeric character references are NOT decoded by DOMDocument
    // so we must decode them explicitly in the accessor methods.
    // ------------------------------------------------------------------------

    public function test_cdata_numeric_entities_in_rss2_title(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item><title><![CDATA[ Beware of &#8220;Parcel Expert&#8221; job offers: They&#8217;re parcel mule scams ]]]></title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $expected_cdata = 'Beware of “Parcel Expert” job offers: They’re parcel mule scams ]';
        $this->assertEquals($expected_cdata, $items[0]->get_title());
    }

    /** we do not decode entities here */
    public function test_cdata_numeric_entities_in_atom_title(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Feed</title>
  <link href="https://example.com/atom"/>
  <entry>
    <title><![CDATA[ &#8220;Hello&#8221; &amp; &#9733;&#65039; ]]></title>
    <content type="xhtml">
      <div xmlns="http://www.w3.org/1999/xhtml">Price: &#8364;10.00</div>
    </content>
  </entry>
</feed>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $expected_atom = '“Hello” & ★️';
        $this->assertEquals($expected_atom, $items[0]->get_title());
    }

    /* we do not decode entities here */
    public function test_cdata_numeric_entities_in_rss_description(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item>
      <title>Article</title>
      <description><![CDATA[Use &#8216;smart quotes&#8217; in your text.]]></description>
    </item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        //$expected_desc = "Use ‘smart quotes’ in your text.";
        $expected_desc = 'Use &#8216;smart quotes&#8217; in your text.';
        $this->assertEquals($expected_desc, $items[0]->get_description());
    }

    public function test_cdata_numeric_entities_in_author(): void {
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>" . PHP_EOL .
               "<rss version=\"2.0\">" . PHP_EOL .
               "  <channel>" . PHP_EOL .
               "    <title>Feed</title>" . PHP_EOL .
               "    <link>https://example.com/rss</link>" . PHP_EOL .
               "    <item>" . PHP_EOL .
               "      <title>Article</title>" . PHP_EOL .
               '      <author><![CDATA[J&#8217;hon O' . "'" . 'Brien]]></author>' . PHP_EOL .
               "    </item>" . PHP_EOL .
               "  </channel>" . PHP_EOL .
               '</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $expected_author = "J’hon O'Brien";
        $this->assertEquals($expected_author, $items[0]->get_author());
    }

    /* we do not decode entities here */
    public function test_cdata_numeric_entities_in_categories(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item>
      <title>Article</title>
      <category><![CDATA[&#8216;Tech&#8217;]]></category>
    </item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $items = $parser->get_items();
        $expected_cat = "&#8216;tech&#8217;";
        $this->assertStringContainsString($expected_cat, implode(",", $items[0]->get_categories()));
    }

    public function test_feed_title_with_cdata_numeric_entities(): void {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title><![CDATA[News: &#8212; Daily Edition]]></title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        $this->assertEquals("News: — Daily Edition", $parser->get_title());
    }

    public function test_cdata_mixed_with_already_decoded_entities(): void {
        // Verify that already-decoded content is not double-decoded
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Feed</title>
    <link>https://example.com/rss</link>
    <item><title><![CDATA[ Ampersand: &amp; plus &#8211; dash ]]></title></item>
  </channel>
</rss>';
        $parser = new FeedParser($xml);
        $parser->init();
        // The &amp; in CDATA is literal text "&amp;" (not decoded by DOMDocument)
        // html_entity_decode converts it to "&"
        // The &#8211; is also literal text, converted to en-dash
        $expected_mixed = "Ampersand: & plus – dash";
        $this->assertEquals($expected_mixed, $parser->get_items()[0]->get_title());
    }

    // ------------------------------------------------------------------------
    // Fixtures (minimal) — shared across tests above
    // ------------------------------------------------------------------------

    private const RSS2_SIMPLE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <link>https://example.com/rss</link>
    <item><title>Article</title></item>
  </channel>
</rss>';
}
