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

	public function test_catchupFeed() : void {
		$feed_url = $this->app_url . "/tests_integration/feed.xml";

		// Subscribe to a feed to get a valid feed_id
		$resp = $this->api(["op" => "subscribeToFeed", "feed_url" => $feed_url]);
		$this->common_assertions($resp);

		print_r($resp);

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
