<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests for FeedItem_RSS-specific methods (get_id, get_date, get_link,
 * get_content, get_description, get_categories, get_enclosures, get_language).
 *
 * FeedItem_RSS extends FeedItem_Common; tests here focus on RSS-specific
 * parsing behavior not covered by FeedParserTest (which tests feed-level
 * methods) or FeedItemCommonTest (which tests shared methods).
 */
final class FeedItemRssTest extends TestCase {

    // =========================================================================
    // Fixtures — get_id()
    // =========================================================================

    private const RSS2_ITEM_WITH_GUID = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>With GUID</title>
      <guid>urn:uuid:abc123</guid>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_NO_GUID = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>No GUID</title>
      <link>https://example.com/2</link>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_GUID_WITH_WHITESPACE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Whitespace GUID</title>
      <guid>  urn:uuid:whitespace  </guid>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_GUID_NON_PERMALINK = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Non PermaLink GUID</title>
      <guid isPermaLink="false">not-a-url</guid>
      <link>https://example.com/5</link>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — get_date()
    // =========================================================================

    private const RSS2_ITEM_PUBDATE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>PubDate</title>
      <link>https://example.com/6</link>
      <pubDate>Mon, 15 Jan 2024 10:30:00 +0000</pubDate>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_DC_DATE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:dc="http://purl.org/dc/elements/1.1/">
  <channel>
    <title>Test</title>
    <item>
      <title>DC Date</title>
      <link>https://example.com/7</link>
      <dc:date>2023-06-20T08:00:00Z</dc:date>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_BOTH_PUBDATE_AND_DC_DATE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:dc="http://purl.org/dc/elements/1.1/">
  <channel>
    <title>Test</title>
    <item>
      <title>Both Dates</title>
      <link>https://example.com/8</link>
      <pubDate>Mon, 01 Mar 2024 12:00:00 +0000</pubDate>
      <dc:date>2023-01-01T00:00:00Z</dc:date>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_NO_DATE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>No Date</title>
      <link>https://example.com/9</link>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — get_link()
    // =========================================================================

    private const RSS2_ITEM_LINK_ATOM_ALTERNATE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel xmlns:atom="http://www.w3.org/2005/Atom">
    <title>Test</title>
    <item>
      <title>Atom Link Alternate</title>
      <link>https://example.com/10</link>
      <atom:link xmlns:atom="http://www.w3.org/2005/Atom" href="https://example.com/10/alt" rel="alternate"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_LINK_ATOM_STANDOUT = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel xmlns:atom="http://www.w3.org/2005/Atom">
    <title>Test</title>
    <item>
      <title>Atom Link Standout</title>
      <link>https://example.com/11</link>
      <atom:link href="https://example.com/11/standout" rel="standout"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_LINK_ATOM_NO_REL = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel xmlns:atom="http://www.w3.org/2005/Atom">
    <title>Test</title>
    <item>
      <title>Atom Link No Rel</title>
      <link>https://example.com/12</link>
      <atom:link href="https://example.com/12/self"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_LINK_ATOM_SELF_IGNORED = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel xmlns:atom="http://www.w3.org/2005/Atom">
    <title>Test</title>
    <item>
      <title>Atom Link Self Ignored</title>
      <link>https://example.com/13</link>
      <atom:link href="https://example.com/13/self" rel="self"/>
      <atom:link href="https://example.com/13/alternate" rel="alternate"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_GUID_PERMALINK_LINK = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>GUID Permalink Link</title>
      <guid isPermaLink="true">https://example.com/14</guid>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_LINK_ELEMENT = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Link Element</title>
      <link>https://example.com/15</link>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_NO_LINK = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>No Link</title>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_LINK_WHITESPACE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Link Whitespace</title>
      <link>  https://example.com/16/trimmed  </link>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — get_title()
    // =========================================================================

    private const RSS2_ITEM_TITLE_WITH_WHITESPACE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>  Title With Spaces  </title>
      <link>https://example.com/17</link>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_TITLE_EMPTY = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title></title>
      <link>https://example.com/18</link>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_TITLE_ENTITY = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Entity &amp;amp; &lt;test&gt;</title>
      <link>https://example.com/19</link>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — get_content()
    // =========================================================================

    private const RSS2_ITEM_CONTENT_ENCODED = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:content="http://purl.org/rss/1.0/modules/content/">
  <channel>
    <title>Test</title>
    <item>
      <title>Content Encoded</title>
      <link>https://example.com/20</link>
      <content:encoded><![CDATA[<p>Full article content</p>]]></content:encoded>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_DESCRIPTION_ONLY = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Description Only</title>
      <link>https://example.com/21</link>
      <description>Short description</description>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_BOTH_CONTENT_AND_DESCRIPTION = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:content="http://purl.org/rss/1.0/modules/content/">
  <channel>
    <title>Test</title>
    <item>
      <title>Both Content and Description</title>
      <link>https://example.com/22</link>
      <description>Short</description>
      <content:encoded><![CDATA[<p>This is a much longer content with more text than the description</p>]]></content:encoded>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_BOTH_DESCRIPTION_LONGER = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:content="http://purl.org/rss/1.0/modules/content/">
  <channel>
    <title>Test</title>
    <item>
      <title>Description Longer</title>
      <link>https://example.com/23</link>
      <description>This description is longer than the content encoded element which is short</description>
      <content:encoded><![CDATA[Short]]></content:encoded>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_NO_CONTENT = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>No Content</title>
      <link>https://example.com/24</link>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — get_description()
    // =========================================================================

    private const RSS2_ITEM_DESCRIPTION_TEXT = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Description Text</title>
      <link>https://example.com/25</link>
      <description>Summary description text</description>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_DESCRIPTION_HTML = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Description HTML</title>
      <link>https://example.com/26</link>
      <description>&lt;p&gt;HTML &lt;strong&gt;description&lt;/strong&gt;&lt;/p&gt;</description>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_NO_DESCRIPTION = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>No Description</title>
      <link>https://example.com/27</link>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — get_categories()
    // =========================================================================

    private const RSS2_ITEM_CATEGORIES = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Categories</title>
      <link>https://example.com/28</link>
      <category>Technology</category>
      <category>Programming</category>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_CATEGORIES_DC_SUBJECT = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:dc="http://purl.org/dc/elements/1.1/">
  <channel>
    <title>Test</title>
    <item>
      <title>DC Subject</title>
      <link>https://example.com/29</link>
      <dc:subject>Science</dc:subject>
      <dc:subject>Research</dc:subject>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_CATEGORIES_BOTH = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:dc="http://purl.org/dc/elements/1.1/">
  <channel>
    <title>Test</title>
    <item>
      <title>Both Categories</title>
      <link>https://example.com/30</link>
      <category>News</category>
      <dc:subject>World</dc:subject>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_NO_CATEGORIES = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>No Categories</title>
      <link>https://example.com/31</link>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_CATEGORIES_COMMA_SEPARATED = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Comma Categories</title>
      <link>https://example.com/32</link>
      <category>one,two,three</category>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_CATEGORIES_NUMERIC = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Numeric Category</title>
      <link>https://example.com/33</link>
      <category>123</category>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — get_enclosures()
    // =========================================================================

    private const RSS2_ITEM_ENCLOSURE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Enclosure</title>
      <link>https://example.com/34</link>
      <enclosure url="https://example.com/podcast.mp3"
                 type="audio/mpeg"
                 length="1234567"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_ENCLOSURE_WITH_DIMENSIONS = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Enclosure Dimensions</title>
      <link>https://example.com/35</link>
      <enclosure url="https://example.com/video.mp4"
                 type="video/mp4"
                 length="9876543"
                 height="720"
                 width="1280"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_ENCLOSURE_NO_TYPE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Enclosure No Type</title>
      <link>https://example.com/36</link>
      <enclosure url="https://example.com/file.bin"
                 length="100"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_ENCLOSURE_MEDIA = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>Test</title>
    <item>
      <title>Media Enclosure</title>
      <link>https://example.com/37</link>
      <enclosure url="https://example.com/podcast.mp3"
                 type="audio/mpeg"
                 length="555"/>
      <media:content url="https://example.com/video.mp4"
                     type="video/mp4"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_ENCLOSURE_MEDIA_THUMBNAIL = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>Test</title>
    <item>
      <title>Media Thumbnail</title>
      <link>https://example.com/38</link>
      <media:thumbnail url="https://example.com/thumb.jpg"
                       width="320"
                       height="240"/>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_ENCLOSURE_MEDIA_GROUP = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
     xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>Test</title>
    <item>
      <title>Media Group</title>
      <link>https://example.com/39</link>
      <media:group>
        <media:content url="https://example.com/group-video.mp4"
                       type="video/mp4"/>
      </media:group>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_NO_ENCLOSURE = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>No Enclosure</title>
      <link>https://example.com/40</link>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — get_language()
    // =========================================================================

    private const RSS2_ITEM_LANG_FEED = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <language>en-US</language>
    <item>
      <title>Feed Lang</title>
      <link>https://example.com/41</link>
    </item>
  </channel>
</rss>';

    private const RSS2_ITEM_NO_LANG = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>No Lang</title>
      <link>https://example.com/42</link>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // Fixtures — multiple entries
    // =========================================================================

    private const RSS2_MULTIPLE_ENTRIES = '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>First Entry</title>
      <link>https://example.com/a</link>
      <guid>id-a</guid>
      <pubDate>Mon, 01 Jan 2024 00:00:00 +0000</pubDate>
    </item>
    <item>
      <title>Second Entry</title>
      <link>https://example.com/b</link>
      <guid>id-b</guid>
      <pubDate>Wed, 15 Jun 2023 12:00:00 +0000</pubDate>
    </item>
    <item>
      <title>Third Entry</title>
      <link>https://example.com/c</link>
      <guid>id-c</guid>
    </item>
  </channel>
</rss>';

    // =========================================================================
    // get_id()
    // =========================================================================

    public function test_get_id_with_guid(): void {
        $parser = new FeedParser(self::RSS2_ITEM_WITH_GUID);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("urn:uuid:abc123", $item->get_id());
    }

    public function test_get_id_fallback_to_link(): void {
        $parser = new FeedParser(self::RSS2_ITEM_NO_GUID);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("https://example.com/2", $item->get_id());
    }

    public function test_get_id_guid_is_cleaned(): void {
        $parser = new FeedParser(self::RSS2_ITEM_GUID_WITH_WHITESPACE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        // clean() trims whitespace around GUID values
        $this->assertEquals("urn:uuid:whitespace", $item->get_id());
    }

    public function test_get_id_non_permalink_guid_fallback_to_link(): void {
        $parser = new FeedParser(self::RSS2_ITEM_GUID_NON_PERMALINK);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        // Non-permalink GUID is still used as id (get_id doesn't check isPermaLink)
        $this->assertEquals("not-a-url", $item->get_id());
    }

    // =========================================================================
    // get_date()
    // =========================================================================

    public function test_get_date_pubdate(): void {
        $parser = new FeedParser(self::RSS2_ITEM_PUBDATE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $date = $item->get_date();
        $this->assertIsInt($date);
        $this->assertEquals(strtotime("Mon, 15 Jan 2024 10:30:00 +0000"), $date);
    }

    public function test_get_date_dc_date(): void {
        $parser = new FeedParser(self::RSS2_ITEM_DC_DATE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $date = $item->get_date();
        $this->assertIsInt($date);
        $this->assertEquals(strtotime("2023-06-20T08:00:00Z"), $date);
    }

    public function test_get_date_prefers_pubdate_over_dc_date(): void {
        $parser = new FeedParser(self::RSS2_ITEM_BOTH_PUBDATE_AND_DC_DATE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $date = $item->get_date();
        $this->assertIsInt($date);
        // Should use pubDate, not dc:date
        $this->assertEquals(strtotime("Mon, 01 Mar 2024 12:00:00 +0000"), $date);
        $this->assertNotEquals(strtotime("2023-01-01T00:00:00Z"), $date);
    }

    public function test_get_date_none(): void {
        $parser = new FeedParser(self::RSS2_ITEM_NO_DATE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertFalse($item->get_date());
    }

    // =========================================================================
    // get_link()
    // =========================================================================

    public function test_get_link_atom_rel_alternate(): void {
        $parser = new FeedParser(self::RSS2_ITEM_LINK_ATOM_ALTERNATE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("https://example.com/10/alt", $item->get_link());
    }

    public function test_get_link_atom_rel_standout(): void {
        $parser = new FeedParser(self::RSS2_ITEM_LINK_ATOM_STANDOUT);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("https://example.com/11/standout", $item->get_link());
    }

    public function test_get_link_atom_no_rel(): void {
        // When atom:link has no rel, it is treated like rel=alternate (accepted)
        $parser = new FeedParser(self::RSS2_ITEM_LINK_ATOM_NO_REL);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("https://example.com/12/self", $item->get_link());
    }

    public function test_get_link_atom_ignores_self_rel(): void {
        $parser = new FeedParser(self::RSS2_ITEM_LINK_ATOM_SELF_IGNORED);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("https://example.com/13/alternate", $item->get_link());
    }

    public function test_get_link_guid_permalink(): void {
        $parser = new FeedParser(self::RSS2_ITEM_GUID_PERMALINK_LINK);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("https://example.com/14", $item->get_link());
    }

    public function test_get_link_element(): void {
        $parser = new FeedParser(self::RSS2_ITEM_LINK_ELEMENT);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("https://example.com/15", $item->get_link());
    }

    public function test_get_link_no_link(): void {
        $parser = new FeedParser(self::RSS2_ITEM_NO_LINK);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("", $item->get_link());
    }

    public function test_get_link_trims_whitespace(): void {
        $parser = new FeedParser(self::RSS2_ITEM_LINK_WHITESPACE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("https://example.com/16/trimmed", $item->get_link());
    }

    // =========================================================================
    // get_title()
    // =========================================================================

    public function test_get_title_trims_whitespace(): void {
        $parser = new FeedParser(self::RSS2_ITEM_TITLE_WITH_WHITESPACE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("Title With Spaces", $item->get_title());
    }

    public function test_get_title_empty(): void {
        $parser = new FeedParser(self::RSS2_ITEM_TITLE_EMPTY);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("", $item->get_title());
    }

    public function test_get_title_decodes_entities(): void {
        $parser = new FeedParser(self::RSS2_ITEM_TITLE_ENTITY);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertStringContainsString("Entity", $item->get_title());
        $this->assertStringContainsString("amp", $item->get_title());
    }

    // =========================================================================
    // get_content()
    // =========================================================================

    public function test_get_content_encoded(): void {
        $parser = new FeedParser(self::RSS2_ITEM_CONTENT_ENCODED);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertStringContainsString("Full article content", $item->get_content());
    }

    public function test_get_content_description_only(): void {
        $parser = new FeedParser(self::RSS2_ITEM_DESCRIPTION_ONLY);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("Short description", $item->get_content());
    }

    public function test_get_content_picks_longer_content(): void {
        $parser = new FeedParser(self::RSS2_ITEM_BOTH_CONTENT_AND_DESCRIPTION);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $content = $item->get_content();
        $this->assertStringContainsString("much longer content", $content);
        $this->assertStringNotContainsString("Short", $content);
    }

    public function test_get_content_picks_longer_description(): void {
        $parser = new FeedParser(self::RSS2_ITEM_BOTH_DESCRIPTION_LONGER);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $content = $item->get_content();
        $this->assertStringContainsString("description is longer", $content);
        $this->assertStringNotContainsString("Short", $content);
    }

    public function test_get_content_none(): void {
        $parser = new FeedParser(self::RSS2_ITEM_NO_CONTENT);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("", $item->get_content());
    }

    // =========================================================================
    // get_description()
    // =========================================================================

    public function test_get_description_text(): void {
        $parser = new FeedParser(self::RSS2_ITEM_DESCRIPTION_TEXT);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("Summary description text", $item->get_description());
    }

    public function test_get_description_html(): void {
        $parser = new FeedParser(self::RSS2_ITEM_DESCRIPTION_HTML);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $desc = $item->get_description();
        $this->assertStringContainsString("HTML", $desc);
        $this->assertStringContainsString("strong", $desc);
    }

    public function test_get_description_none(): void {
        $parser = new FeedParser(self::RSS2_ITEM_NO_DESCRIPTION);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("", $item->get_description());
    }

    // =========================================================================
    // get_categories()
    // =========================================================================

    public function test_get_categories_rss_category(): void {
        $parser = new FeedParser(self::RSS2_ITEM_CATEGORIES);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $cats = $item->get_categories();
        $this->assertCount(2, $cats);
        $this->assertContains("technology", $cats);
        $this->assertContains("programming", $cats);
    }

    public function test_get_categories_dc_subject(): void {
        $parser = new FeedParser(self::RSS2_ITEM_CATEGORIES_DC_SUBJECT);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $cats = $item->get_categories();
        $this->assertCount(2, $cats);
        $this->assertContains("science", $cats);
        $this->assertContains("research", $cats);
    }

    public function test_get_categories_both(): void {
        $parser = new FeedParser(self::RSS2_ITEM_CATEGORIES_BOTH);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $cats = $item->get_categories();
        $this->assertEquals(["news", "world"], $cats);
    }

    public function test_get_categories_none(): void {
        $parser = new FeedParser(self::RSS2_ITEM_NO_CATEGORIES);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEmpty($item->get_categories());
    }

    public function test_get_categories_comma_separated(): void {
        $parser = new FeedParser(self::RSS2_ITEM_CATEGORIES_COMMA_SEPARATED);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $cats = $item->get_categories();
        $this->assertCount(3, $cats);
        $this->assertContains("one", $cats);
        $this->assertContains("two", $cats);
        $this->assertContains("three", $cats);
    }

    public function test_get_categories_numeric_prefixed(): void {
        $parser = new FeedParser(self::RSS2_ITEM_CATEGORIES_NUMERIC);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $cats = $item->get_categories();
        $this->assertCount(1, $cats);
        $this->assertEquals("t:123", $cats[0]);
    }

    // =========================================================================
    // get_enclosures()
    // =========================================================================

    public function test_get_enclosure_basic(): void {
        $parser = new FeedParser(self::RSS2_ITEM_ENCLOSURE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $encs = $item->get_enclosures();
        $this->assertCount(1, $encs);
        $this->assertEquals("https://example.com/podcast.mp3", $encs[0]->link);
        $this->assertEquals("audio/mpeg", $encs[0]->type);
        $this->assertEquals("1234567", $encs[0]->length);
    }

    public function test_get_enclosure_with_dimensions(): void {
        $parser = new FeedParser(self::RSS2_ITEM_ENCLOSURE_WITH_DIMENSIONS);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $encs = $item->get_enclosures();
        $this->assertCount(1, $encs);
        $this->assertEquals("720", $encs[0]->height);
        $this->assertEquals("1280", $encs[0]->width);
    }

    public function test_get_enclosure_no_type(): void {
        $parser = new FeedParser(self::RSS2_ITEM_ENCLOSURE_NO_TYPE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $encs = $item->get_enclosures();
        $this->assertCount(1, $encs);
        $this->assertEquals("", $encs[0]->type);
    }

    public function test_get_enclosure_combined_with_media(): void {
        $parser = new FeedParser(self::RSS2_ITEM_ENCLOSURE_MEDIA);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $encs = $item->get_enclosures();
        // RSS enclosure + media:content = 2 enclosures
        $this->assertCount(2, $encs);
    }

    public function test_get_enclosure_media_thumbnail(): void {
        $parser = new FeedParser(self::RSS2_ITEM_ENCLOSURE_MEDIA_THUMBNAIL);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $encs = $item->get_enclosures();
        $this->assertCount(1, $encs);
        $this->assertEquals("image/generic", $encs[0]->type);
        $this->assertEquals("https://example.com/thumb.jpg", $encs[0]->link);
        $this->assertEquals("320", $encs[0]->width);
        $this->assertEquals("240", $encs[0]->height);
    }

    public function test_get_enclosure_media_group(): void {
        $parser = new FeedParser(self::RSS2_ITEM_ENCLOSURE_MEDIA_GROUP);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $encs = $item->get_enclosures();
        $this->assertCount(1, $encs);
        $this->assertEquals("https://example.com/group-video.mp4", $encs[0]->link);
        $this->assertEquals("video/mp4", $encs[0]->type);
    }

    public function test_get_enclosure_none(): void {
        $parser = new FeedParser(self::RSS2_ITEM_NO_ENCLOSURE);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEmpty($item->get_enclosures());
    }

    // =========================================================================
    // get_language()
    // =========================================================================

    public function test_get_language_feed_level(): void {
        $parser = new FeedParser(self::RSS2_ITEM_LANG_FEED);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("en-US", $item->get_language());
    }

    public function test_get_language_none(): void {
        $parser = new FeedParser(self::RSS2_ITEM_NO_LANG);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        /** @var \FeedItem_RSS $item */
        $item = $items[0];
        $this->assertEquals("", $item->get_language());
    }

    // =========================================================================
    // Multiple entries
    // =========================================================================

    public function test_multiple_entries_have_independent_ids(): void {
        $parser = new FeedParser(self::RSS2_MULTIPLE_ENTRIES);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        $this->assertCount(3, $items);
        $this->assertEquals("id-a", $items[0]->get_id());
        $this->assertEquals("id-b", $items[1]->get_id());
        $this->assertEquals("id-c", $items[2]->get_id());
    }

    public function test_multiple_entries_have_independent_dates(): void {
        $parser = new FeedParser(self::RSS2_MULTIPLE_ENTRIES);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        $this->assertIsInt($items[0]->get_date());
        $this->assertEquals(strtotime("Mon, 01 Jan 2024 00:00:00 +0000"), $items[0]->get_date());

        $this->assertIsInt($items[1]->get_date());
        $this->assertEquals(strtotime("Wed, 15 Jun 2023 12:00:00 +0000"), $items[1]->get_date());

        $this->assertFalse($items[2]->get_date());
    }

    public function test_multiple_entries_have_independent_links(): void {
        $parser = new FeedParser(self::RSS2_MULTIPLE_ENTRIES);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        $this->assertEquals("https://example.com/a", $items[0]->get_link());
        $this->assertEquals("https://example.com/b", $items[1]->get_link());
        $this->assertEquals("https://example.com/c", $items[2]->get_link());
    }

    public function test_multiple_entries_have_independent_titles(): void {
        $parser = new FeedParser(self::RSS2_MULTIPLE_ENTRIES);
        $this->assertTrue($parser->init());
        $items = $parser->get_items();
        $this->assertEquals("First Entry", $items[0]->get_title());
        $this->assertEquals("Second Entry", $items[1]->get_title());
        $this->assertEquals("Third Entry", $items[2]->get_title());
    }
}
