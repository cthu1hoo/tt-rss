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

    /**
     * Count actions for a given filter.
     */
    private function countActions(int $filterId): int {
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            'SELECT COUNT(*) FROM ttrss_filters2_actions WHERE filter_id = ?');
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

    // ── edit() ────────────────────────────────────────────────────────────────

    public function test_edit_returns_filter_with_rules_and_actions(): void {
        // Seed filter id=1 has 1 rule and 1 action
        $resp = $this->invokeHandler('Pref_Filters', 'edit', [
            'id' => '1',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $data = $resp['response'] ?? [];

        $this->assertEquals(1, $data['id']);
        $this->assertEquals('Rust-related articles', $data['title']);
        $this->assertTrue($data['enabled']);
        $this->assertFalse($data['match_any_rule']);
        $this->assertFalse($data['inverse']);

        // Rules
        $this->assertCount(1, $data['rules']);
        $this->assertEquals('Rust', $data['rules'][0]['reg_exp']);
        $this->assertEquals('1', $data['rules'][0]['filter_type']);
        $this->assertEquals(['1'], $data['rules'][0]['feed_id']);

        // Actions
        $this->assertCount(1, $data['actions']);
        $this->assertEquals('4', $data['actions'][0]['action_id']);
        $this->assertEquals('rust-interest', $data['actions'][0]['action_param_label']);

        // Lookup tables
        $this->assertArrayHasKey('1', $data['filter_types']);
        $this->assertArrayHasKey('1', $data['action_types']);
        $this->assertArrayHasKey('labels', $data);
    }

    public function test_edit_returns_multiple_rules(): void {
        // Seed filter id=2 has 2 rules
        $resp = $this->invokeHandler('Pref_Filters', 'edit', [
            'id' => '2',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertCount(2, ($resp['response']['rules'] ?? []));
    }

    public function test_edit_returns_match_any_rule_flag(): void {
        // Seed filter id=2 has match_any_rule=true
        $resp = $this->invokeHandler('Pref_Filters', 'edit', [
            'id' => '2',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertTrue($resp['response']['match_any_rule']);
    }

    public function test_edit_nonexistent_filter_returns_defaults(): void {
        // When id=0, edit() returns defaults (the code path: empty($filter_id) is true)
        $resp = $this->invokeHandler('Pref_Filters', 'edit', [
            'id' => '0',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $data = $resp['response'] ?? [];
        $this->assertEquals(0, $data['id']);
        $this->assertEquals('', $data['title']);
        $this->assertIsArray($data['rules']);
        $this->assertIsArray($data['actions']);
    }

    public function test_edit_filter_with_no_rules(): void {
        // Create a filter with no rules
        $resp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Empty filter',
            'enabled' => '1',
        ]);
        $this->assertResponseOk($resp['response'] ?? []);
        $filter = $this->getLastFilter();
        $id = $filter['id'];

        $editResp = $this->invokeHandler('Pref_Filters', 'edit', [
            'id' => (string) $id,
        ]);

        $this->assertResponseOk($editResp['response'] ?? []);
        $this->assertIsArray($editResp['response']['rules']);
        $this->assertIsArray($editResp['response']['actions']);

        // Clean up
        $this->removeFilter($id);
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

    public function test_editsave_adds_new_rules(): void {
        // Create a filter with no rules, then add one via editsave
        $resp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Rules test filter',
            'enabled' => '1',
        ]);
        $this->assertResponseOk($resp['response'] ?? []);
        $filter = $this->getLastFilter();
        $id = $filter['id'];
        $this->assertEquals(0, $this->countRules($id));

        // Add a rule via editsave
        $newRule = json_encode([
            'reg_exp' => 'test-pattern',
            'filter_type' => '1',
            'feed_id' => ['0'],
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => (string) $id,
            'title' => $filter['title'],
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => [$newRule],
            'action' => '[]',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals(1, $this->countRules($id));

        // Verify rule content
        $pdo = Db::pdo();
        $row = $pdo->query("SELECT reg_exp, filter_type, match_on FROM ttrss_filters2_rules WHERE filter_id = $id")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('test-pattern', $row['reg_exp']);
        $this->assertEquals('1', $row['filter_type']);
        $this->assertEquals('["0"]', $row['match_on']);

        // Clean up
        $this->removeFilter($id);
    }

    public function test_editsave_adds_new_actions(): void {
        // Create a filter with no actions, then add one via editsave
        $resp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Actions test filter',
            'enabled' => '1',
        ]);
        $this->assertResponseOk($resp['response'] ?? []);
        $filter = $this->getLastFilter();
        $id = $filter['id'];
        $this->assertEquals(0, $this->countActions($id));

        // Add an action via editsave (action_id 4 = tag)
        $newAction = json_encode([
            'action_id' => '4',
            'action_param' => 'my-test-tag',
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => (string) $id,
            'title' => $filter['title'],
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => '[]',
            'action' => [$newAction],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals(1, $this->countActions($id));

        // Verify action content
        $pdo = Db::pdo();
        $row = $pdo->query("SELECT action_id, action_param FROM ttrss_filters2_actions WHERE filter_id = $id")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('4', $row['action_id']);
        $this->assertEquals('my-test-tag', $row['action_param']);

        // Clean up
        $this->removeFilter($id);
    }

    public function test_editsave_replaces_rules_and_actions(): void {
        // Seed filter id=1 has 1 rule and 1 action
        $this->assertEquals(1, $this->countRules(1));
        $this->assertEquals(1, $this->countActions(1));

        // Replace with 2 rules and 2 actions
        $rule1 = json_encode([
            'reg_exp' => 'pattern-one',
            'filter_type' => '1',
            'feed_id' => ['0'],
        ]);
        $rule2 = json_encode([
            'reg_exp' => 'pattern-two',
            'filter_type' => '2',
            'feed_id' => ['0'],
        ]);
        $action1 = json_encode([
            'action_id' => '4',
            'action_param' => 'tag-one',
        ]);
        $action2 = json_encode([
            'action_id' => '4',
            'action_param' => 'tag-two',
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => '1',
            'title' => 'Replaced rules filter',
            'enabled' => '1',
            'match_any_rule' => '1',
            'inverse' => '0',
            'rule' => [$rule1, $rule2],
            'action' => [$action1, $action2],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals(2, $this->countRules(1), 'Should have 2 rules after replacement');
        $this->assertEquals(2, $this->countActions(1), 'Should have 2 actions after replacement');

        // Verify old content is gone
        $pdo = Db::pdo();
        $rules = $pdo->query("SELECT reg_exp FROM ttrss_filters2_rules WHERE filter_id = 1 ORDER BY reg_exp")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertEquals(['pattern-one', 'pattern-two'], $rules);

        // Clean up — restore original state
        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => '1',
            'title' => 'Rust-related articles',
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => [json_encode(['reg_exp' => 'Rust', 'filter_type' => '1', 'feed_id' => ['1']])],
            'action' => [json_encode(['action_id' => '4', 'action_param' => 'rust-interest'])],
        ]);
    }

    public function test_editsave_partial_update_keeps_other_fields(): void {
        // Create a filter, then update only the title
        $resp = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Original title',
            'enabled' => '1',
            'match_any_rule' => '1',
            'inverse' => '1',
        ]);
        $this->assertResponseOk($resp['response'] ?? []);
        $filter = $this->getLastFilter();
        $id = $filter['id'];

        // Update only title — enabled, match_any_rule, inverse should stay
        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => (string) $id,
            'title' => 'New title only',
            'enabled' => '1',
            'match_any_rule' => '1',
            'inverse' => '1',
            'rule' => '[]',
            'action' => '[]',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $updated = $this->getFilter($id);
        $this->assertEquals('New title only', $updated['title']);
        $this->assertTrue(sql_bool_to_bool($updated['enabled']));
        $this->assertTrue(sql_bool_to_bool($updated['match_any_rule']));
        $this->assertTrue(sql_bool_to_bool($updated['inverse']));

        // Clean up
        $this->removeFilter($id);
    }

    // ── join() ────────────────────────────────────────────────────────────────

    public function test_join_merges_rules_into_base_filter(): void {
        // Filter 1 has 1 rule, Filter 3 has 0 rules
        // After join(1,3): Filter 1 should still have 1 rule (nothing to merge)
        $this->assertEquals(1, $this->countRules(1));
        $this->assertEquals(0, $this->countRules(3));

        $resp = $this->invokeHandler('Pref_Filters', 'join', [
            'ids' => [1, 3],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals(1, $this->countRules(1));
        $this->assertNull($this->getFilter(3), 'Source filter should be deleted');
    }

    public function test_join_merges_actions_into_base_filter(): void {
        // Filter 1 has 1 action, Filter 3 has 0 actions
        $this->assertEquals(1, $this->countActions(1));
        $this->assertEquals(0, $this->countActions(3));

        $resp = $this->invokeHandler('Pref_Filters', 'join', [
            'ids' => [1, 3],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals(1, $this->countActions(1));
        $this->assertNull($this->getFilter(3), 'Source filter should be deleted');
    }

    public function test_join_with_nonzero_source_rules(): void {
        // Create two filters with rules
        $resp1 = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Base filter',
            'enabled' => '1',
        ]);
        $resp2 = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Source filter',
            'enabled' => '1',
        ]);
        $this->assertResponseOk($resp1['response'] ?? []);
        $this->assertResponseOk($resp2['response'] ?? []);

        $base = $this->getFilter(1);
        $source = $this->getLastFilter();
        $baseId = $base['id'];
        $sourceId = $source['id'];

        // Add a rule to the source filter
        $rule = json_encode([
            'reg_exp' => 'join-test-pattern',
            'filter_type' => '1',
            'feed_id' => ['0'],
        ]);
        $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => (string) $sourceId,
            'title' => $source['title'],
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => [$rule],
            'action' => '[]',
        ]);

        $this->assertEquals(1, $this->countRules($baseId));
        $this->assertEquals(1, $this->countRules($sourceId));

        // Join: base filter should get the source's rule
        $resp = $this->invokeHandler('Pref_Filters', 'join', [
            'ids' => [$baseId, $sourceId],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals(2, $this->countRules($baseId),
            'Base filter should have both its own rule and the merged rule');
        $this->assertNull($this->getFilter($sourceId), 'Source filter should be deleted');

        // Verify the merged rule exists
        $pdo = Db::pdo();
        $rules = $pdo->query(
            "SELECT reg_exp FROM ttrss_filters2_rules WHERE filter_id = $baseId ORDER BY reg_exp")
            ->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('join-test-pattern', $rules);

        // Clean up
        $this->removeFilter($baseId);
    }

    public function test_join_sets_match_any_rule_on_base(): void {
        // Seed filter 3 has match_any_rule=false
        $this->assertFalse(sql_bool_to_bool($this->getFilter(3)['match_any_rule']));

        $resp = $this->invokeHandler('Pref_Filters', 'join', [
            'ids' => [3, 1],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        // Filter 3 is the base, should have match_any_rule=true after join
        $base = $this->getFilter(3);
        $this->assertNotNull($base);
        $this->assertTrue(sql_bool_to_bool($base['match_any_rule']),
            'Base filter should have match_any_rule=true after join');

        // Clean up — restore seed state
        $resp = $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => '3',
            'title' => 'Disabled filter (for testing)',
            'enabled' => '0',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => '[]',
            'action' => '[]',
        ]);
    }

    public function test_join_single_filter_is_noop(): void {
        $beforeCount = $this->countFilters();
        $beforeRules = $this->countRules(1);

        $resp = $this->invokeHandler('Pref_Filters', 'join', [
            'ids' => [1],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($beforeCount, $this->countFilters(),
            'Joining a single filter should not change filter count');
        $this->assertEquals($beforeRules, $this->countRules(1),
            'Joining a single filter should not change rule count');
    }

    public function test_join_nonexistent_ids_is_noop(): void {
        $beforeCount = $this->countFilters();

        $resp = $this->invokeHandler('Pref_Filters', 'join', [
            'ids' => [99999, 99998],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($beforeCount, $this->countFilters(),
            'Joining nonexistent filters should not change anything');
    }

    public function test_join_optimizes_duplicate_actions(): void {
        // Create two filters with the same action
        $resp1 = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Base dup filter',
            'enabled' => '1',
        ]);
        $resp2 = $this->invokeHandler('Pref_Filters', 'add', [
            'title' => 'Source dup filter',
            'enabled' => '1',
        ]);
        $this->assertResponseOk($resp1['response'] ?? []);
        $this->assertResponseOk($resp2['response'] ?? []);

        $base = $this->getFilter(1);
        $source = $this->getLastFilter();
        $baseId = $base['id'];
        $sourceId = $source['id'];

        // Add the same action to both filters
        $action = json_encode([
            'action_id' => '4',
            'action_param' => 'dup-tag',
        ]);
        $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => (string) $baseId,
            'title' => $base['title'],
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => '[]',
            'action' => [$action],
        ]);
        $this->invokeHandler('Pref_Filters', 'editsave', [
            'id' => (string) $sourceId,
            'title' => $source['title'],
            'enabled' => '1',
            'match_any_rule' => '0',
            'inverse' => '0',
            'rule' => '[]',
            'action' => [$action],
        ]);

        $this->assertEquals(1, $this->countActions($baseId));
        $this->assertEquals(1, $this->countActions($sourceId));

        // Join — actions from source move to base, _optimize deduplicates
        $resp = $this->invokeHandler('Pref_Filters', 'join', [
            'ids' => [$baseId, $sourceId],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        // After join: source deleted, base has merged actions (deduplicated by _optimize)
        $this->assertNull($this->getFilter($sourceId));
        // The base should have 1 action (the original + merged one, deduplicated)
        $pdo = Db::pdo();
        $actions = $pdo->query(
            "SELECT id, action_id, action_param FROM ttrss_filters2_actions WHERE filter_id = $baseId")
            ->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(1, $actions,
            'Duplicate actions should be optimized away');

        // Clean up
        $this->removeFilter($baseId);
    }

    // ── savefilterorder() / filtersortreset() ─────────────────────────────────

    public function test_savefilterorder_updates_order_ids(): void {
        // Seed filters have order_id 1, 2, 3
        $f1 = $this->getFilter(1);
        $f2 = $this->getFilter(2);
        $f3 = $this->getFilter(3);
        $this->assertEquals(1, $f1['order_id']);
        $this->assertEquals(2, $f2['order_id']);
        $this->assertEquals(3, $f3['order_id']);

        // Reorder: 3, 1, 2
        $payload = json_encode([
            'items' => [
                [
                    'items' => [
                        ['_reference' => 'FILTER:3'],
                        ['_reference' => 'FILTER:1'],
                        ['_reference' => 'FILTER:2'],
                    ],
                ],
            ],
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'savefilterorder', [
            'payload' => $payload,
        ]);

        $this->assertResponseOk($resp['response'] ?? []);

        $this->assertEquals(0, $this->getFilter(3)['order_id']);
        $this->assertEquals(1, $this->getFilter(1)['order_id']);
        $this->assertEquals(2, $this->getFilter(2)['order_id']);
    }

    public function test_savefilterorder_skips_invalid_ids(): void {
        $f1 = $this->getFilter(1);
        $before = $f1['order_id'];

        // Payload with invalid filter ID mixed with valid one
        $payload = json_encode([
            'items' => [
                [
                    'items' => [
                        ['_reference' => 'FILTER:99999'],
                        ['_reference' => 'FILTER:1'],
                    ],
                ],
            ],
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'savefilterorder', [
            'payload' => $payload,
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        // Filter 1 should get order_id 1 (skipping the invalid 99999)
        $this->assertEquals(1, $this->getFilter(1)['order_id']);

        // Restore original order
        $this->invokeHandler('Pref_Filters', 'savefilterorder', [
            'payload' => json_encode([
                'items' => [['items' => [
                    ['_reference' => 'FILTER:1'],
                    ['_reference' => 'FILTER:2'],
                    ['_reference' => 'FILTER:3'],
                ]]],
            ]),
        ]);
    }

    public function test_savefilterorder_empty_payload(): void {
        // Verify order_ids are unchanged after empty payload
        $before = $this->getFilter(1)['order_id'];

        $resp = $this->invokeHandler('Pref_Filters', 'savefilterorder', [
            'payload' => '',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($before, $this->getFilter(1)['order_id'],
            'Empty payload should not change order_ids');
    }

    public function test_filtersortreset_clears_all_order_ids(): void {
        // Set some custom order_ids
        $this->invokeHandler('Pref_Filters', 'savefilterorder', [
            'payload' => json_encode([
                'items' => [['items' => [
                    ['_reference' => 'FILTER:1'],
                    ['_reference' => 'FILTER:2'],
                    ['_reference' => 'FILTER:3'],
                ]]],
            ]),
        ]);
        $this->assertEquals(0, $this->getFilter(1)['order_id']);
        $this->assertEquals(1, $this->getFilter(2)['order_id']);
        $this->assertEquals(2, $this->getFilter(3)['order_id']);

        // Reset
        $resp = $this->invokeHandler('Pref_Filters', 'filtersortreset', []);
        $this->assertResponseOk($resp['response'] ?? []);

        // All order_ids should be 0
        $this->assertEquals(0, $this->getFilter(1)['order_id']);
        $this->assertEquals(0, $this->getFilter(2)['order_id']);
        $this->assertEquals(0, $this->getFilter(3)['order_id']);
    }

    // ── editrule() ────────────────────────────────────────────────────────────

    public function test_editrule_returns_multiselect_html(): void {
        // Seed data has 4 feeds in 2 categories
        $resp = $this->invokeHandler('Pref_Filters', 'editrule', [
            'ids' => [],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $data = $resp['response'] ?? [];
        $this->assertArrayHasKey('multiselect', $data);

        $html = $data['multiselect'];
        $this->assertStringContainsString('<select', $html);
        $this->assertStringContainsString('id="feed_id"', $html);
        $this->assertStringContainsString('value="0"', $html);
        $this->assertStringContainsString('All feeds', $html);
        // Should contain seed feed names
        $this->assertStringContainsString('Hacker News', $html);
        $this->assertStringContainsString('The Register', $html);
        $this->assertStringContainsString('Ars Technica', $html);
        $this->assertStringContainsString('MIT Tech Review', $html);
    }

    public function test_editrule_with_selected_ids(): void {
        // Request with feed_id=1 pre-selected
        $resp = $this->invokeHandler('Pref_Filters', 'editrule', [
            'ids' => ['1'],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $html = $resp['response']['multiselect'];
        // Feed 1 (Hacker News) should be selected
        // HTML uses single quotes: value='1' selected="1"
        $this->assertStringContainsString("value='1'", $html);
        $this->assertStringContainsString('selected="1"', $html);
    }

    // ── printRuleName() / printActionName() ───────────────────────────────────

    public function test_printrulename_returns_formatted_rule(): void {
        $rule = json_encode([
            'reg_exp' => 'Rust',
            'filter_type' => '1',
            'feed_id' => ['1'],
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'printRuleName', [
            'rule' => $rule,
        ]);

        // These return plain text, not JSON — check raw body
        $text = $resp['body'] ?? '';
        $this->assertNotEmpty($text, 'printRuleName should return text body');
        $this->assertStringContainsString('Rust', $text);
        $this->assertStringContainsString('Title', $text);
        $this->assertStringContainsString('Hacker News', $text);
        $this->assertStringContainsString('<span', $text);
    }

    public function test_printrulename_with_inverse(): void {
        $rule = json_encode([
            'reg_exp' => 'test',
            'filter_type' => '2',
            'feed_id' => ['0'],
            'inverse' => true,
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'printRuleName', [
            'rule' => $rule,
        ]);

        $text = $resp['body'] ?? '';
        $this->assertNotEmpty($text, 'printRuleName should return text body');
        $this->assertStringContainsString('test', $text);
        $this->assertStringContainsString('Content', $text);
        $this->assertStringContainsString('All feeds', $text);
        $this->assertStringContainsString('inverse', $text);
    }

    public function test_printactionname_returns_formatted_action(): void {
        $action = json_encode([
            'action_id' => '4',
            'action_param' => 'my-tag',
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'printActionName', [
            'action' => $action,
        ]);

        $text = $resp['body'] ?? '';
        $this->assertNotEmpty($text, 'printActionName should return text body');
        $this->assertStringContainsString('Assign tags', $text);
        $this->assertStringContainsString('my-tag', $text);
    }

    public function test_printactionname_mark_as_read(): void {
        $action = json_encode([
            'action_id' => '3',
            'action_param' => '',
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'printActionName', [
            'action' => $action,
        ]);

        $text = $resp['body'] ?? '';
        $this->assertNotEmpty($text, 'printActionName should return text body');
        $this->assertStringContainsString('Set starred', $text);
    }

    // ── getfiltertree() ───────────────────────────────────────────────────────

    public function test_getfiltertree_returns_tree_structure(): void {
        $resp = $this->invokeHandler('Pref_Filters', 'getfiltertree', []);

        $this->assertResponseOk($resp['response'] ?? []);
        $data = $resp['response'] ?? [];

        $this->assertArrayHasKey('identifier', $data);
        $this->assertArrayHasKey('label', $data);
        $this->assertArrayHasKey('items', $data);
        $this->assertCount(1, $data['items']);

        $root = $data['items'][0];
        $this->assertEquals('root', $root['id']);
        $this->assertEquals('Filters', $root['name']);
        $this->assertTrue($root['enabled']);
        $this->assertArrayHasKey('items', $root);
    }

    public function test_getfiltertree_includes_seed_filters(): void {
        $resp = $this->invokeHandler('Pref_Filters', 'getfiltertree', []);

        $this->assertResponseOk($resp['response'] ?? []);
        $root = $resp['response']['items'][0];
        $filters = $root['items'];

        // Seed has 3 filters
        $this->assertCount(3, $filters);

        // Find each seed filter
        $by_id = [];
        foreach ($filters as $f) {
            $by_id[$f['bare_id']] = $f;
        }

        $this->assertArrayHasKey(1, $by_id);
        $this->assertArrayHasKey(2, $by_id);
        $this->assertArrayHasKey(3, $by_id);

        // Filter 1 has 1 rule, 1 action
        $this->assertStringContainsString('(1 rule)', $by_id[1]['name']);
        $this->assertStringContainsString('Rust-related articles', $by_id[1]['bare_name']);

        // Filter 2 has 2 rules
        $this->assertStringContainsString('(2 rules)', $by_id[2]['name']);

        // Filter 3 is disabled
        $this->assertFalse($by_id[3]['enabled']);
    }

    public function test_getfiltertree_includes_rules_html(): void {
        $resp = $this->invokeHandler('Pref_Filters', 'getfiltertree', []);

        $this->assertResponseOk($resp['response'] ?? []);
        $root = $resp['response']['items'][0];
        $filters = $root['items'];

        $by_id = [];
        foreach ($filters as $f) {
            $by_id[$f['bare_id']] = $f;
        }

        // Filter 1 should have rules HTML
        $rules_html = $by_id[1]['rules'];
        $this->assertStringContainsString('<li', $rules_html);
        $this->assertStringContainsString('Rust', $rules_html);
        $this->assertStringContainsString('Title', $rules_html);
        $this->assertStringContainsString('Hacker News', $rules_html);
    }

    public function test_getfiltertree_empty_when_no_filters(): void {
        // Remove all seed filters
        $this->invokeHandler('Pref_Filters', 'remove', [
            'ids' => [1, 2, 3],
        ]);

        $resp = $this->invokeHandler('Pref_Filters', 'getfiltertree', []);

        $this->assertResponseOk($resp['response'] ?? []);
        $root = $resp['response']['items'][0];
        $this->assertIsArray($root['items']);
        $this->assertCount(0, $root['items']);

        // Restore seed filters
        $this->invokeHandler('Pref_Filters', 'add', ['title' => 'Rust-related articles', 'enabled' => '1']);
        $this->invokeHandler('Pref_Filters', 'add', ['title' => 'AI news from all feeds', 'enabled' => '1']);
        $this->invokeHandler('Pref_Filters', 'add', ['title' => 'Disabled filter (for testing)', 'enabled' => '0']);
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

    // ── clone() ───────────────────────────────────────────────────────────────

    public function test_clone_single_filter(): void {
        // Seed filter id=1 has 1 rule and 1 action
        $beforeCount = $this->countFilters();
        $this->assertEquals(1, $this->countRules(1));
        $this->assertEquals(1, $this->countActions(1));

        $resp = $this->invokeHandler('Pref_Filters', 'clone', [
            'ids' => [1],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($beforeCount + 1, $this->countFilters());

        // Find the cloned filter (newest, since seed filters are IDs 1-3)
        $cloned = $this->getLastFilter();
        $this->assertNotNull($cloned);
        $this->assertNotEquals(1, $cloned['id'], 'Cloned filter should have a new ID');
        $this->assertStringContainsString('Clone of', $cloned['title']);
        $this->assertFalse(sql_bool_to_bool($cloned['enabled']), 'Cloned filter should be disabled');
        $this->assertEquals(sql_bool_to_bool($cloned['match_any_rule']), sql_bool_to_bool($this->getFilter(1)['match_any_rule']));
        $this->assertEquals(sql_bool_to_bool($cloned['inverse']), sql_bool_to_bool($this->getFilter(1)['inverse']));

        // Clone should have copied rules and actions
        $this->assertEquals(1, $this->countRules($cloned['id']));
        $this->assertEquals(1, $this->countActions($cloned['id']));

        // Clean up
        $this->removeFilter($cloned['id']);
    }

    public function test_clone_single_filter_with_custom_title(): void {
        $beforeCount = $this->countFilters();

        $resp = $this->invokeHandler('Pref_Filters', 'clone', [
            'ids' => [1],
            'new_filter_title' => 'My custom clone',
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($beforeCount + 1, $this->countFilters());

        $cloned = $this->getLastFilter();
        $this->assertNotNull($cloned);
        $this->assertEquals('My custom clone', $cloned['title']);

        // Clean up
        $this->removeFilter($cloned['id']);
    }

    public function test_clone_preserves_match_any_rule(): void {
        // Seed filter id=2 has match_any_rule=true
        $seed = $this->getFilter(2);
        $this->assertTrue(sql_bool_to_bool($seed['match_any_rule']));

        $resp = $this->invokeHandler('Pref_Filters', 'clone', [
            'ids' => [2],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $cloned = $this->getLastFilter();
        $this->assertNotNull($cloned);
        $this->assertTrue(sql_bool_to_bool($cloned['match_any_rule']),
            'Cloned filter should preserve match_any_rule');

        // Clean up
        $this->removeFilter($cloned['id']);
    }

    public function test_clone_preserves_inverse_flag(): void {
        // Seed filter id=3 has inverse=false
        $seed = $this->getFilter(3);
        $this->assertFalse(sql_bool_to_bool($seed['inverse']));

        $resp = $this->invokeHandler('Pref_Filters', 'clone', [
            'ids' => [3],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $cloned = $this->getLastFilter();
        $this->assertNotNull($cloned);
        $this->assertFalse(sql_bool_to_bool($cloned['inverse']),
            'Cloned filter should preserve inverse flag');

        // Clean up
        $this->removeFilter($cloned['id']);
    }

    public function test_clone_multiple_filters(): void {
        $beforeCount = $this->countFilters();

        $resp = $this->invokeHandler('Pref_Filters', 'clone', [
            'ids' => [1, 2],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($beforeCount + 2, $this->countFilters());

        // When cloning multiple, titles are auto-generated ("Clone of X")
        // Get the two newest filters
        $pdo = Db::pdo();
        $rows = $pdo->query(
            "SELECT id, title FROM ttrss_filters2 WHERE owner_uid = " . $_SESSION['uid'] .
            " ORDER BY id DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);

        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertStringContainsString('Clone of', $row['title']);
        }

        // Clean up
        foreach ($rows as $row) {
            $this->removeFilter((int) $row['id']);
        }
    }

    public function test_clone_skips_nonexistent_filter(): void {
        $beforeCount = $this->countFilters();

        // Filter ID 99999 doesn't exist
        $resp = $this->invokeHandler('Pref_Filters', 'clone', [
            'ids' => [99999],
        ]);

        // Should not error — just creates nothing
        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($beforeCount, $this->countFilters(),
            'Cloning non-existent filter should not create anything');
    }

    public function test_clone_mixed_valid_invalid_ids(): void {
        $beforeCount = $this->countFilters();

        // Mix of valid (id=1) and invalid (id=99999)
        $resp = $this->invokeHandler('Pref_Filters', 'clone', [
            'ids' => [1, 99999],
        ]);

        $this->assertResponseOk($resp['response'] ?? []);
        $this->assertEquals($beforeCount + 1, $this->countFilters(),
            'Should clone only the valid filter');

        $cloned = $this->getLastFilter();
        $this->assertNotNull($cloned);
        $this->assertStringContainsString('Clone of', $cloned['title']);

        // Clean up
        $this->removeFilter($cloned['id']);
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
