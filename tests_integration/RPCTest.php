<?php
/** @group integration */
final class RPCTest extends DbTestCase {

	/**
	 * Helper to capture RPC method output via output buffering.
	 *
	 * @param array<string, mixed> $request
	 * @return string Raw output from the RPC method
	 */
	private function captureRpcOutput(string $method, array $request): string {
		$_REQUEST = $request;

		$rpc = new RPC([]);

		ob_start();
		$rpc->$method();
		$output = ob_get_clean();

		return $output;
	}

	/**
	 * Verify that publ() sets published=1 and last_published to a valid timestamp.
	 */
	public function test_publ_publish_article(): void {
		$ref_id = 1; // seed.sql entry with ref_id=1

		// Verify initial state: published should be NULL/false
		$pdo = Db::pdo();
		$stmt = $pdo->prepare("SELECT published, last_published FROM ttrss_user_entries WHERE ref_id = ? AND owner_uid = ?");
		$stmt->execute([$ref_id, 1]);
		$initial = $stmt->fetch();

		$this->assertFalse($initial['published']);
		$this->assertNull($initial['last_published']);

		// Call publ to publish the article
		$output = $this->captureRpcOutput('publ', [
			'pub' => '1',
			'id'  => (string) $ref_id,
		]);

		// Verify JSON response
		$result = json_decode($output, true);
		$this->assertArrayHasKey('message', $result);
		$this->assertEquals('UPDATE_COUNTERS', $result['message']);

		// Verify database state after publ
		$stmt->execute([$ref_id, 1]);
		$updated = $stmt->fetch();

		$this->assertTrue($updated['published']);
		$this->assertNotNull($updated['last_published']);
	}

	/**
	 * Verify that publ() sets published=0 (un-publishes the article).
	 */
	public function test_publ_unpublish_article(): void {
		$ref_id = 3; // seed.sql entry with ref_id=3, initially marked=true

		$pdo = Db::pdo();

		// First publish it
		$this->captureRpcOutput('publ', [
			'pub' => '1',
			'id'  => (string) $ref_id,
		]);

		$stmt = $pdo->prepare("SELECT published, last_published FROM ttrss_user_entries WHERE ref_id = ? AND owner_uid = ?");
		$stmt->execute([$ref_id, 1]);
		$published = $stmt->fetch();

		$this->assertTrue($published['published']);
		$this->assertNotNull($published['last_published']);

		// Now unpublish it
		$output = $this->captureRpcOutput('publ', [
			'pub' => '0',
			'id'  => (string) $ref_id,
		]);

		$result = json_decode($output, true);
		$this->assertEquals('UPDATE_COUNTERS', $result['message']);

		$stmt->execute([$ref_id, 1]);
		$updated = $stmt->fetch();

		$this->assertFalse($updated['published']);
		$this->assertNotNull($updated['last_published']);
	}

	/**
	 * Verify that mark() sets marked=1 and last_marked to a valid timestamp.
	 */
	public function test_mark_star_article(): void {
		$ref_id = 6; // seed.sql entry with ref_id=6, initially marked=false

		// Verify initial state: marked should be false
		$pdo = Db::pdo();
		$stmt = $pdo->prepare("SELECT marked, last_marked FROM ttrss_user_entries WHERE ref_id = ? AND owner_uid = ?");
		$stmt->execute([$ref_id, 1]);
		$initial = $stmt->fetch();

		$this->assertFalse($initial['marked']);
		$this->assertNull($initial['last_marked']);

		// Call mark to star the article
		$output = $this->captureRpcOutput('mark', [
			'mark' => '1',
			'id'   => (string) $ref_id,
		]);

		// Verify JSON response
		$result = json_decode($output, true);
		$this->assertArrayHasKey('message', $result);
		$this->assertEquals('UPDATE_COUNTERS', $result['message']);

		// Verify database state after mark
		$stmt->execute([$ref_id, 1]);
		$updated = $stmt->fetch();

		$this->assertTrue($updated['marked']);
		$this->assertNotNull($updated['last_marked']);
	}

	/**
	 * Verify that mark() sets marked=0 (un-stars the article).
	 */
	public function test_mark_unstar_article(): void {
		$ref_id = 7; // seed.sql entry with ref_id=7, initially marked=false

		$pdo = Db::pdo();

		// First star it
		$this->captureRpcOutput('mark', [
			'mark' => '1',
			'id'   => (string) $ref_id,
		]);

		$stmt = $pdo->prepare("SELECT marked, last_marked FROM ttrss_user_entries WHERE ref_id = ? AND owner_uid = ?");
		$stmt->execute([$ref_id, 1]);
		$marked = $stmt->fetch();

		$this->assertTrue($marked['marked']);
		$this->assertNotNull($marked['last_marked']);

		// Now un-star it
		$output = $this->captureRpcOutput('mark', [
			'mark' => '0',
			'id'   => (string) $ref_id,
		]);

		$result = json_decode($output, true);
		$this->assertEquals('UPDATE_COUNTERS', $result['message']);

		$stmt->execute([$ref_id, 1]);
		$updated = $stmt->fetch();

		$this->assertFalse($updated['marked']);
		$this->assertNotNull($updated['last_marked']);
	}

	/**
	 * Verify that publ() updates last_published timestamp each time.
	 */
	public function test_publ_updates_last_published_timestamp(): void {
		$ref_id = 5;

		$pdo = Db::pdo();
		$stmt = $pdo->prepare("SELECT last_published FROM ttrss_user_entries WHERE ref_id = ? AND owner_uid = ?");

		// First publish
		$this->captureRpcOutput('publ', [
			'pub' => '1',
			'id'  => (string) $ref_id,
		]);

		$stmt->execute([$ref_id, 1]);
		$first = $stmt->fetch();
		$first_published = $first['last_published'];

		// Wait a moment and publish again
		usleep(1000010); // ~1 second to ensure timestamp differs

		$this->captureRpcOutput('publ', [
			'pub' => '1',
			'id'  => (string) $ref_id,
		]);

		$stmt->execute([$ref_id, 1]);
		$second = $stmt->fetch();
		$second_published = $second['last_published'];

		// The second timestamp should be >= the first
		$this->assertTrue(strtotime($second_published) >= strtotime($first_published));
	}
}
