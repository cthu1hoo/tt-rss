<?php
/** @group integration */
final class ApiTest extends IntegrationTestCase {

	public function test_getVersion() : void {
		$resp = $this->api(["op" => "getVersion"]);

		$this->common_assertions($resp);
		$this->assertArrayHasKey("version", $resp['content']);
	}

	public function test_getUnread() : void {
		$resp = $this->api(["op" => "getUnread"]);
		$this->common_assertions($resp);

		$this->assertArrayHasKey("unread", $resp['content']);
	}

	public function test_subscribeToFeed() : void {

		$feed_url = $this->app_url . "/tests_integration/feed.xml";

		$resp = $this->api(["op" => "subscribeToFeed", "feed_url" => $feed_url]);
		$this->common_assertions($resp);

		$this->assertArrayHasKey("feed_id", $resp['content']['status']);
	}

	public function test_getCounters() : void {
		$resp = $this->api(["op" => "getCounters"]);
		$this->common_assertions($resp);

		foreach ($resp['content'] as $ctr) {
			$this->assertIsArray($ctr);

			foreach (["id", "counter"] as $k) {
				$this->assertArrayHasKey($k, $ctr);
				$this->assertNotNull($ctr[$k]);
			}
		}
	}

	public function test_getFeedTree() : void {
		$resp = $this->api(["op" => "getFeedTree"]);

		$this->assertArrayHasKey('categories', $resp['content']);
		$this->assertArrayHasKey('items', $resp['content']['categories']);

		foreach ($resp['content']['categories']['items'] as $cat) {

			foreach (["id", "bare_id", "name", "items"] as $k) {
				$this->assertArrayHasKey($k, $cat);
			}

			foreach ($cat['items'] as $feed) {
				$this->assertIsArray($feed);

				foreach (["id", "name", "unread", "bare_id"] as $k) {
					$this->assertArrayHasKey($k, $feed);
					$this->assertNotNull($feed[$k]);
				}
			}
		}
	}

	public function test_getHeadlines() : void {
		foreach (["0", "-1", "-2", "-3", "-4", "-6"] as $feed_id) {
			$resp = $this->api(["op" => "getHeadlines", "feed_id" => $feed_id]);
			$this->assertIsArray($resp);
		}
	}

	public function test_getArticle_markAsRead_verify() : void {
		// Article 1 (uuid-hn-001) starts as unread (from seed.sql)
		$article_id = 1;

		// 1. Retrieve the article and verify initial state
		$resp = $this->api(["op" => "getArticle", "article_id" => $article_id]);
		$this->common_assertions($resp);

		$articles = $resp['content'];
		$this->assertIsArray($articles);
		$this->assertNotEmpty($articles);

		$article = $articles[0];
		$this->assertEquals($article_id, $article['id']);
		$this->assertTrue($article['unread'], "Article should start as unread");
		$this->assertFalse($article['marked'], "Article should not be marked initially");
		$this->assertArrayHasKey('title', $article);
		$this->assertArrayHasKey('guid', $article);
		$this->assertArrayHasKey('content', $article);
		$this->assertArrayHasKey('feed_id', $article);

		// 2. Mark the article as read using updateArticle
		// field=2 (unread), mode=0 (false)
		$resp = $this->api([
			"op" => "updateArticle",
			"article_ids" => $article_id,
			"field" => 2,
			"mode" => 0,
		]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);
		$this->assertEquals(1, $resp['content']['updated']);

		// 3. Retrieve the article again and verify the change
		$resp = $this->api(["op" => "getArticle", "article_id" => $article_id]);
		$this->common_assertions($resp);

		$article = $resp['content'][0];
		$this->assertFalse($article['unread'], "Article should now be read");

		// 4. Toggle unread back to true (mode=2 toggles)
		$resp = $this->api([
			"op" => "updateArticle",
			"article_ids" => $article_id,
			"field" => 2,
			"mode" => 2,
		]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);

		// 5. Verify it is unread again after toggle
		$resp = $this->api(["op" => "getArticle", "article_id" => $article_id]);
		$this->common_assertions($resp);

		$article = $resp['content'][0];
		$this->assertTrue($article['unread'], "Article should be unread after toggle");
	}

	public function test_markArticleAsMarked() : void {
		// Article 3 (uuid-hn-003) starts as marked=true (from seed.sql)
		$article_id = 3;

		// 1. Retrieve the article and verify initial state
		$resp = $this->api(["op" => "getArticle", "article_id" => $article_id]);
		$this->common_assertions($resp);

		$article = $resp['content'][0];
		$this->assertTrue($article['marked'], "Article should start as marked");

		// 2. Unmark the article (field=0=marked, mode=0=false)
		$resp = $this->api([
			"op" => "updateArticle",
			"article_ids" => $article_id,
			"field" => 0,
			"mode" => 0,
		]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);

		// 3. Verify it is now unmarked
		$resp = $this->api(["op" => "getArticle", "article_id" => $article_id]);
		$this->common_assertions($resp);

		$article = $resp['content'][0];
		$this->assertFalse($article['marked'], "Article should now be unmarked");
	}

	public function test_subscribeUnsubscribeLifecycle() : void {
		$feed_url = $this->app_url . "/tests_integration/feed.xml";

		// 1. Subscribe to a feed
		$resp = $this->api(["op" => "subscribeToFeed", "feed_url" => $feed_url]);
		$this->common_assertions($resp);
		$this->assertArrayHasKey("feed_id", $resp['content']['status']);

		$feed_id = $resp['content']['status']['feed_id'];
		$this->assertIsInt($feed_id);

		// 2. Verify the feed appears in getFeedTree
		$resp = $this->api(["op" => "getFeedTree"]);
		$this->common_assertions($resp);

		$found = false;
		foreach ($resp['content']['categories']['items'] as $cat) {
			foreach ($cat['items'] as $feed) {
				if (($feed['bare_id'] ?? -1) === $feed_id) {
					$found = true;
					$this->assertIsString($feed['name']);
					$this->assertArrayHasKey("unread", $feed);
					break 2;
				}
			}
		}
		$this->assertTrue($found, "Subscribed feed should appear in getFeedTree");

		// 3. Unsubscribe from the feed
		$resp = $this->api(["op" => "unsubscribeFeed", "feed_id" => $feed_id]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);

		// 4. Verify the feed no longer appears in getFeedTree
		$resp = $this->api(["op" => "getFeedTree"]);
		$this->common_assertions($resp);

		$found = false;
		foreach ($resp['content']['categories']['items'] as $cat) {
			foreach ($cat['items'] as $feed) {
				if (($feed['bare_id'] ?? -1) === $feed_id) {
					$found = true;
					break 2;
				}
			}
		}
		$this->assertFalse($found, "Unsubscribed feed should not appear in getFeedTree");
	}

	public function test_catchupFeed() : void {
		$feed_url = $this->app_url . "/tests_integration/feed.xml";

		// Subscribe to a feed to get a valid feed_id
		$resp = $this->api(["op" => "subscribeToFeed", "feed_url" => $feed_url]);
		$this->common_assertions($resp);

		$feed_id = $resp['content']['status']['feed_id'];
		$this->assertIsInt($feed_id);

		// Test catchupFeed with default mode ("all")
		$resp = $this->api(["op" => "catchupFeed", "feed_id" => $feed_id]);
		$this->common_assertions($resp);
		$this->assertArrayHasKey("status", $resp['content']);
		$this->assertEquals("OK", $resp['content']['status']);

		// Test catchupFeed with explicit mode "all"
		$resp = $this->api(["op" => "catchupFeed", "feed_id" => $feed_id, "mode" => "all"]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);

		// Test catchupFeed with mode "1day"
		$resp = $this->api(["op" => "catchupFeed", "feed_id" => $feed_id, "mode" => "1day"]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);

		// Test catchupFeed with mode "1week"
		$resp = $this->api(["op" => "catchupFeed", "feed_id" => $feed_id, "mode" => "1week"]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);

		// Test catchupFeed with mode "2week"
		$resp = $this->api(["op" => "catchupFeed", "feed_id" => $feed_id, "mode" => "2week"]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);

		// Test catchupFeed with is_cat=false (feed mode)
		$resp = $this->api(["op" => "catchupFeed", "feed_id" => $feed_id, "is_cat" => false]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);

		// Test catchupFeed with is_cat=true (category mode)
		$resp = $this->api(["op" => "catchupFeed", "feed_id" => $feed_id, "is_cat" => true]);
		$this->common_assertions($resp);
		$this->assertEquals("OK", $resp['content']['status']);
	}

}
