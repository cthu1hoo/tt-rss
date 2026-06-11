<?php
/** @group integration */
final class OPMLHandlerTest extends HandlerTestCase {

    // ──────────────────────────────────────────────────────────────────────
    // OPML Export
    // ──────────────────────────────────────────────────────────────────────

    public function test_export_returns_valid_xml(): void {
        $resp = $this->invokeHandler('OPML', 'export', []);

        $this->assertNotEmpty($resp['body']);
        $this->assertStringContainsString('<?xml version="1.0" encoding="utf-8"?>', $resp['body']);
        $this->assertStringContainsString('<opml version="1.0">', $resp['body']);
        $this->assertStringContainsString('<body>', $resp['body']);
        $this->assertStringContainsString('</opml>', $resp['body']);

        // Validate XML is well-formed
        $dom = new DOMDocument();
        $this->assertTrue(
            $dom->loadXML($resp['body']),
            'Exported OPML should be well-formed XML'
        );
    }

    public function test_export_includes_feeds(): void {
        $resp = $this->invokeHandler('OPML', 'export', []);

        // seed.sql creates 4 feeds
        $this->assertStringContainsString('Hacker News', $resp['body']);
        $this->assertStringContainsString('The Register', $resp['body']);
        $this->assertStringContainsString('Ars Technica', $resp['body']);
        $this->assertStringContainsString('MIT Tech Review', $resp['body']);

        // Each feed should have xmlUrl attribute
        $this->assertStringContainsString('xmlUrl="https://hnrss.org/frontpage"', $resp['body']);
    }

    public function test_export_includes_categories(): void {
        $resp = $this->invokeHandler('OPML', 'export', []);

        // seed.sql creates 2 categories
        $this->assertStringContainsString('Technology', $resp['body']);
        $this->assertStringContainsString('Science &amp; Nature', $resp['body']);
    }

    public function test_export_with_settings_includes_prefs(): void {
        $resp = $this->invokeHandler('OPML', 'export', [
            'include_settings' => 'true',
        ]);

        $this->assertStringContainsString('tt-rss-prefs', $resp['body']);
        $this->assertStringContainsString('tt-rss-labels', $resp['body']);
        $this->assertStringContainsString('tt-rss-filters', $resp['body']);
    }

    public function test_export_without_settings_excludes_prefs(): void {
        $resp = $this->invokeHandler('OPML', 'export', [
            'include_settings' => 'false',
        ]);

        $this->assertStringNotContainsString('tt-rss-prefs', $resp['body']);
        $this->assertStringNotContainsString('tt-rss-labels', $resp['body']);
        $this->assertStringNotContainsString('tt-rss-filters', $resp['body']);
    }

    // Note: Content-Disposition header (with filename) is set by Response::opml()
    // but is not accessible through the invokeHandler() output buffer,
    // so we skip header-level assertions here.

    // ──────────────────────────────────────────────────────────────────────
    // OPML Import
    // ──────────────────────────────────────────────────────────────────────

    private function createTestOpmlXml(array $feeds = [], array $categories = []): string {
        $xml = '<?xml version="1.0" encoding="utf-8"?>
<opml version="1.0">
  <head>
    <title>Test Import</title>
  </head>
  <body>';

        foreach ($categories as $catName) {
            // ttrssSortOrder is required by the import code when creating a new category
            $xml .= "<outline text=\"$catName\" ttrssSortOrder=\"0\">\n";
            foreach ($feeds as $feed) {
                if (isset($feed['category']) && $feed['category'] === $catName) {
                    // ttrssUpdateInterval, ttrssSortOrder, ttrssPurgeInterval are required
                    // by the feed import code (OPML::opml_import_feed)
                    $xml .= sprintf(
                        '<outline type="rss" text="%s" xmlUrl="%s" htmlUrl="%s" '
                        . 'ttrssSortOrder="0" ttrssUpdateInterval="0" ttrssPurgeInterval="0"/>' . "\n",
                        htmlspecialchars($feed['title']),
                        htmlspecialchars($feed['url']),
                        htmlspecialchars($feed['site_url'] ?? '')
                    );
                }
            }
            $xml .= "</outline>\n";
        }

        $xml .= "</body></opml>";
        return $xml;
    }

    private function writeTestOpmlFile(string $xml): string {
        $tmpFile = tempnam(sys_get_temp_dir(), 'opml_test_');
        file_put_contents($tmpFile, $xml);
        return $tmpFile;
    }

    public function test_import_adds_feeds(): void {
        $opmlXml = $this->createTestOpmlXml([
            ['title' => 'Test Feed 1', 'url' => 'https://example.com/feed1.xml', 'category' => 'Imported'],
            ['title' => 'Test Feed 2', 'url' => 'https://example.com/feed2.xml', 'category' => 'Imported'],
        ], ['Imported']);

        $tmpFile = $this->writeTestOpmlFile($opmlXml);

        // Pref_Feeds::importOpml() expects the file via $_FILES or a direct filename
        // Since we're testing through the API, we need to simulate the upload
        // The handler reads from $_FILES['opml_file'] when no filename is provided
        // For direct filename testing, we'll use the CLI-style path

        // We'll test via direct method invocation instead, since the API layer
        // involves file upload simulation
        $opml = new OPML([]);

        // Use reflection to call the private method with the file path
        $result = $opml->opml_import(1, $tmpFile);

        $this->assertTrue($result, 'OPML import should succeed');

        // Verify feeds were added
        $pdo = Db::pdo();
        $sth = $pdo->prepare("SELECT COUNT(*) FROM ttrss_feeds WHERE feed_url IN (?, ?) AND owner_uid = ?");
        $sth->execute(['https://example.com/feed1.xml', 'https://example.com/feed2.xml', 1]);
        $this->assertEquals(2, (int) $sth->fetchColumn());

        unlink($tmpFile);
    }

    public function test_import_skips_duplicate_feeds(): void {
        // Pre-existing feed with same URL
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            "INSERT INTO ttrss_feeds (id, owner_uid, title, feed_url, update_interval) VALUES (100, 1, 'Existing Feed', 'https://example.com/existing.xml', 0)"
        );
        $sth->execute();

        $opmlXml = $this->createTestOpmlXml([
            ['title' => 'Existing Feed', 'url' => 'https://example.com/existing.xml', 'category' => 'Imported'],
            ['title' => 'New Feed', 'url' => 'https://example.com/new.xml', 'category' => 'Imported'],
        ], ['Imported']);

        $tmpFile = $this->writeTestOpmlFile($opmlXml);

        $opml = new OPML([]);
        $result = $opml->opml_import(1, $tmpFile);

        $this->assertTrue($result, 'OPML import should succeed even with duplicates');

        // Pre-existing feed (1) + new feed (1) = 2 total; duplicate was correctly skipped
        $sth = $pdo->prepare("SELECT COUNT(*) FROM ttrss_feeds WHERE feed_url IN ('https://example.com/existing.xml', 'https://example.com/new.xml') AND owner_uid = ?");
        $sth->execute([1]);
        $this->assertEquals(2, (int) $sth->fetchColumn());

        // Verify the new feed was actually added
        $sth = $pdo->prepare("SELECT id FROM ttrss_feeds WHERE feed_url = 'https://example.com/new.xml' AND owner_uid = ?");
        $sth->execute([1]);
        $this->assertNotNull($sth->fetch(), 'New feed should have been imported');

        unlink($tmpFile);
    }

    public function test_import_invalid_xml_returns_false(): void {
        $tmpFile = $this->writeTestOpmlFile('<not a valid xml');

        $opml = new OPML([]);
        $result = $opml->opml_import(1, $tmpFile);

        $this->assertFalse($result, 'Invalid XML should return false');

        unlink($tmpFile);
    }

    public function test_import_no_owner_uid_returns_null(): void {
        $opml = new OPML([]);

        $result = $opml->opml_import(0);

        $this->assertNull($result, 'Import with uid=0 should return null');
    }

    // ──────────────────────────────────────────────────────────────────────
    // get_feed_category()
    // ──────────────────────────────────────────────────────────────────────

    public function test_get_feed_category_existing(): void {
        $opml = new OPML([]);

        // 'Technology' exists from seed.sql with id=1
        $result = $opml->get_feed_category('Technology', 1, 0);

        $this->assertEquals(1, $result);
    }

    public function test_get_feed_category_nonexistent(): void {
        $opml = new OPML([]);

        $result = $opml->get_feed_category('Nonexistent Category', 1, 0);

        $this->assertEquals(0, $result);
    }

    public function test_get_feed_category_with_parent(): void {
        $opml = new OPML([]);

        // 'Science & Nature' has id=2 and parent_cat IS NULL (parent=0)
        $result = $opml->get_feed_category('Science & Nature', 1, 0);

        $this->assertEquals(2, $result);
    }

    public function test_get_feed_category_case_sensitive(): void {
        $opml = new OPML([]);

        // Category names are case-sensitive in the DB query
        $result = $opml->get_feed_category('technology', 1, 0);

        $this->assertEquals(0, $result, 'Category lookup should be case-sensitive');
    }

    // ──────────────────────────────────────────────────────────────────────
    // OPML Export — deeper XML structure validation
    // ──────────────────────────────────────────────────────────────────────

    public function test_export_xml_structure_parsed(): void {
        $resp = $this->invokeHandler('OPML', 'export', ['include_settings' => 'true']);

        $dom = new DOMDocument();
        $dom->loadXML($resp['body']);

        $xpath = new DOMXPath($dom);

        // Check root element
        $opmlNodes = $xpath->query('//opml');
        $this->assertCount(1, $opmlNodes);

        // Check head
        $headNodes = $xpath->query('//opml/head');
        $this->assertCount(1, $headNodes);

        $titleNodes = $xpath->query('//opml/head/title');
        $this->assertCount(1, $titleNodes);
        $this->assertEquals('Tiny Tiny RSS Feed Export', $titleNodes->item(0)->textContent);

        // Check body
        $bodyNodes = $xpath->query('//opml/body');
        $this->assertCount(1, $bodyNodes);

        // Count feed outlines (type="rss")
        $feedNodes = $xpath->query('//outline[@type="rss"]');
        $this->assertGreaterThan(0, $feedNodes->length, 'Should have at least one feed');

        // Count category outlines (no type attribute, has text/title)
        $categoryNodes = $xpath->query('//outline[not(@type) and @text]');
        $this->assertGreaterThan(0, $categoryNodes->length, 'Should have at least one category');
    }

    public function test_export_includes_html_url_when_present(): void {
        $resp = $this->invokeHandler('OPML', 'export', ['include_settings' => 'false']);

        // Hacker News feed has site_url set
        $dom = new DOMDocument();
        $dom->loadXML($resp['body']);

        $xpath = new DOMXPath($dom);

        // Find the Hacker News outline
        $hnFeeds = $xpath->query('//outline[@xmlUrl="https://hnrss.org/frontpage"]');
        $this->assertCount(1, $hnFeeds);

        // Should have htmlUrl attribute
        $this->assertStringContainsString('htmlUrl="https://news.ycombinator.com"', $resp['body']);
    }

    public function test_export_includes_ttrss_sort_order_when_settings_included(): void {
        $resp = $this->invokeHandler('OPML', 'export', ['include_settings' => 'true']);

        // When include_settings=true, feeds should have ttrssSortOrder attribute
        $dom = new DOMDocument();
        $dom->loadXML($resp['body']);

        $xpath = new DOMXPath($dom);
        $rssFeeds = $xpath->query('//outline[@type="rss"]');

        foreach ($rssFeeds as $feed) {
            $this->assertTrue(
                $feed->hasAttribute('ttrssSortOrder'),
                'Each feed should have ttrssSortOrder when settings are included'
            );
        }
    }

    public function test_export_excludes_ttrss_attributes_when_settings_excluded(): void {
        $resp = $this->invokeHandler('OPML', 'export', ['include_settings' => 'false']);

        // When include_settings=false, feeds should NOT have ttrssSortOrder
        $dom = new DOMDocument();
        $dom->loadXML($resp['body']);

        $xpath = new DOMXPath($dom);
        $rssFeeds = $xpath->query('//outline[@type="rss"]');

        foreach ($rssFeeds as $feed) {
            $this->assertFalse(
                $feed->hasAttribute('ttrssSortOrder'),
                'Each feed should NOT have ttrssSortOrder when settings are excluded'
            );
        }
    }
}
