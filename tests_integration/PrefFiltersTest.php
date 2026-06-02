<?php
/** @group integration */
final class PrefFiltersTest extends HandlerTestCase {

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Count filters owned by the current session user.
     */
    private function countFilters(): int {
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            'SELECT COUNT(*) FROM ttrss_filters2 WHERE owner_uid = ?');
        $sth->execute([$_SESSION['uid']]);
        return (int) $sth->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getLastFilter(): ?array {
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            'SELECT * FROM ttrss_filters2 WHERE owner_uid = ? ORDER BY id DESC LIMIT 1');
        $sth->execute([$_SESSION['uid']]);
        $row = $sth->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getFilter(int $id): ?array {
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            'SELECT * FROM ttrss_filters2 WHERE id = ? AND owner_uid = ?');
        $sth->execute([$id, $_SESSION['uid']]);
        $row = $sth->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Count rules for a given filter.
     */
    private function countRules(int $filterId): int {
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            'SELECT COUNT(*) FROM ttrss_filters2_rules WHERE filter_id = ?');
        $sth->execute([$filterId]);
        return (int) $sth->fetchColumn();
    }

    // ── add() ─────────────────────────────────────────────────────────────────

    public function test_add_creates_filter(): void {
        $before = $this->countFilters();

        $resp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Test filter via add()',
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($before + 1, $this->countFilters());

        $filter = $this->getLastFilter();
        $this->assertNotNull($filter);
        $this->assertEquals('Test filter via add()', $filter['title']);
        $this->assertTrue(sql_bool_to_bool($filter['enabled']));
        $this->assertFalse(sql_bool_to_bool($filter['match_any_rule']));
        $this->assertFalse(sql_bool_to_bool($filter['inverse']));

        // Clean up
        $this->removeFilter($filter['id']);
    }

    public function test_add_with_all_options(): void {
        $resp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Complex filter',
            'enabled' => '1',
            'match_any_rule' => '1',
            'inverse' => '1',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $filter = $this->getLastFilter();
        $this->assertNotNull($filter);
        $this->assertTrue(sql_bool_to_bool($filter['enabled']));
        $this->assertTrue(sql_bool_to_bool($filter['match_any_rule']));
        $this->assertTrue(sql_bool_to_bool($filter['inverse']));

        // Clean up
        $this->removeFilter($filter['id']);
    }

    public function test_add_default_enabled_is_false(): void {
        // When enabled is not passed, getBool defaults to false
        $resp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Default enabled filter',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $filter = $this->getLastFilter();
        $this->assertNotNull($filter);
        $this->assertFalse(sql_bool_to_bool($filter['enabled']));

        // Clean up
        $this->removeFilter($filter['id']);
    }

    // ── editSave() ────────────────────────────────────────────────────────────

    public function test_editsave_updates_filter(): void {
        // Use seed filter id=1
        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => '1',
            'title' => 'Updated seed filter title',
            'enabled' => '0',
            'match_any_rule' => '1',
            'inverse' => '1',
            'rule' => '[]',
            'action' => '[]',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);

        $filter = $this->getFilter(1);
        $this->assertNotNull($filter);
        $this->assertEquals('Updated seed filter title', $filter['title']);
        $this->assertFalse(sql_bool_to_bool($filter['enabled']));
        $this->assertTrue(sql_bool_to_bool($filter['match_any_rule']));
        $this->assertTrue(sql_bool_to_bool($filter['inverse']));
    }

    public function test_editsave_nonexistent_filter_no_error(): void {
        // Should not throw, but affects 0 rows
        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => '999999',
            'title' => 'Ghost filter',
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => '[]',
            'action' => '[]',
        ]);

        // No error response — the handler doesn't check existence
        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertNull($this->getFilter(999999));
    }

    public function test_editsave_clears_existing_rules(): void {
        // Seed filter id=1 has 1 rule. Replace with empty rules.
        $this->assertEquals(1, $this->countRules(1));

        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => '1',
            'title' => 'Cleared rules filter',
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => '[]',
            'action' => '[]',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals(0, $this->countRules(1));
    }

    // ── remove() ──────────────────────────────────────────────────────────────

    public function test_remove_single_filter(): void {
        // Create a filter to remove
        $resp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'To be removed',
            'enabled' => '1',
        ]);
        $filter = $this->getLastFilter();
        $this->assertNotNull($filter);
        $id = $filter['id'];

        $removeResp = $this->invokeHandler('Pref_Filters', 'remove', [
            'ids' => [$id],
        ]);

        $this->assertResponseOk($removeResp['response'] ?? []);
        $this->assertNull($this->getFilter($id));
    }

    public function test_remove_multiple_filters(): void {
        // Create two filters
        $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Remove me 1',
            'enabled' => '1',
        ]);
        $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Remove me 2',
            'enabled' => '1',
        ]);

        // Get the two most recently created filters (IDs 1,2,3 are from seed)
        $pdo = Db::pdo();
        $rows = $pdo->query(
            "SELECT id FROM ttrss_filters2 WHERE owner_uid = " . $_SESSION['uid'] .
            " ORDER BY id DESC LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
        $f1 = ['id' => (int) $rows[0]];
        $f2 = ['id' => (int) $rows[1]];

        $removeResp = $this->invokeHandler('Pref_Filters', 'remove', [
            'ids' => [$f1['id'], $f2['id']],
        ]);

        $this->assertResponseOk($removeResp['response'] ?? []);
        $this->assertNull($this->getFilter($f1['id']));
        $this->assertNull($this->getFilter($f2['id']));
    }

    // ── Full lifecycle ────────────────────────────────────────────────────────

    public function test_full_filter_lifecycle(): void {
        // 1. Add a filter
        $addResp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Lifecycle test filter',
            'enabled' => '1',
            'match_any_rule' => '0',
        ]);
        $this->assertResponseOk($addResp['response'] ?? []);
        $filter = $this->getLastFilter();
        $this->assertNotNull($filter);
        $id = $filter['id'];

        // 2. Edit the filter
        $editResp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => (string) $id,
            'title' => 'Lifecycle test filter (updated)',
            'enabled' => '0',
            'match_any_rule' => '1',
            'inverse' => '0',
            'rule' => '[]',
            'action' => '[]',
        ]);
        $this->assertResponseOk($editResp['response'] ?? []);

        $updated = $this->getFilter($id);
        $this->assertNotNull($updated);
        $this->assertEquals('Lifecycle test filter (updated)', $updated['title']);
        $this->assertFalse(sql_bool_to_bool($updated['enabled']));
        $this->assertTrue(sql_bool_to_bool($updated['match_any_rule']));

        // 3. Remove the filter
        $removeResp = $this->invokeHandler('Pref_Filters', 'remove', [
            'ids' => [$id],
        ]);
        $this->assertResponseOk($removeResp['response'] ?? []);
        $this->assertNull($this->getFilter($id));
    }

    // ── Cleanup helper ────────────────────────────────────────────────────────

    /**
     * Remove a filter by ID (helper used by tests to clean up).
     */
    private function removeFilter(int $id): void {
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            'DELETE FROM ttrss_filters2 WHERE id = ? AND owner_uid = ?');
        $sth->execute([$id, $_SESSION['uid']]);
    }
}
