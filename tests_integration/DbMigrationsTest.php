<?php
/** @group integration */
final class DbMigrationsTest extends DbTestCase {

    /** @var string temporary directory for SQL fixtures */
    private string $tmpDir;

    /** @var string path to the pgsql subdirectory */
    private string $pgsqlPath;

    /** @var string path to the migrations subdirectory */
    private string $migrationsPath;

    /** @var string migrations table name used in tests */
    private string $migrationsTable;

    /** @var list<string> tables created by this test, for cleanup */
    private array $createdTables = [];

    // =========================================================================
    // Setup / Teardown
    // =========================================================================

    protected function setUp(): void {
        parent::setUp();

        $this->tmpDir = sys_get_temp_dir() . '/tt-rss-db-migrations-test-' . uniqid();
        $this->pgsqlPath = $this->tmpDir . '/pgsql';
        $this->migrationsPath = $this->pgsqlPath . '/migrations';
        $this->migrationsTable = 'ttrss_migrations_test_' . uniqid();

        // Create directory structure
        mkdir($this->pgsqlPath, 0755, true);
        mkdir($this->migrationsPath, 0755, true);
    }

    protected function tearDown(): void {
        // Drop any tables we created
        $pdo = Db::pdo();
        foreach ($this->createdTables as $table) {
            try {
                $pdo->query("DROP TABLE IF EXISTS {$table}");
            } catch (\Throwable $_) {
                // Ignore
            }
        }

        // Drop the test migrations table if it exists
        try {
            $pdo->query("DROP TABLE IF EXISTS {$this->migrationsTable}");
        } catch (\Throwable $_) {
            // Ignore
        }
        // Clean up temporary directory tree
        $this->rmdirRecursive($this->tmpDir);

        parent::tearDown();
    }

    private function rmdirRecursive(string $dir): void {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->rmdirRecursive($path) : unlink($path);
        }
        rmdir($dir);
    }

    /**
     * Create a migration SQL file with the given version number.
     */
    private function createMigrationFile(int $version, string $sql): void {
        file_put_contents($this->migrationsPath . "/{$version}.sql", $sql);
    }

    /**
     * Create the base schema.sql file.
     */
    private function createBaseSchema(string $sql): void {
        file_put_contents($this->pgsqlPath . '/schema.sql', $sql);
    }

    /**
     * Build a Db_Migrations instance configured for this test.
     */
    private function buildMigrations(
        bool $baseIsLatest = true,
        int $maxVersionOverride = 0
    ): Db_Migrations {
        $migrations = new Db_Migrations();
        $migrations->initialize(
            $this->tmpDir,
            $this->migrationsTable,
            $baseIsLatest,
            $maxVersionOverride
        );
        return $migrations;
    }

    /**
     * Get the current version from the migrations table directly via SQL.
     */
    private function getStoredVersion(): ?int {
        $pdo = Db::pdo();
        try {
            $sth = $pdo->query("SELECT schema_version FROM {$this->migrationsTable}");
            $row = $sth->fetch();
            return $row ? (int) $row['schema_version'] : null;
        } catch (\PDOException) {
            return null;
        }
    }

    /**
     * Register a table name so it gets cleaned up in tearDown().
     */
    private function registerTable(string $table): void {
        $this->createdTables[] = $table;
    }

    // =========================================================================
    // initialize()
    // =========================================================================

    public function test_initialize_sets_paths_correctly(): void {
        $migrations = $this->buildMigrations();

        $refBasePath = new \ReflectionProperty($migrations, 'base_path');
        $refBasePath->setAccessible(true);
        $this->assertEquals($this->pgsqlPath, $refBasePath->getValue($migrations));

        $refMigrationsPath = new \ReflectionProperty($migrations, 'migrations_path');
        $refMigrationsPath->setAccessible(true);
        $this->assertEquals($this->migrationsPath, $refMigrationsPath->getValue($migrations));

        $refTable = new \ReflectionProperty($migrations, 'migrations_table');
        $refTable->setAccessible(true);
        $this->assertEquals($this->migrationsTable, $refTable->getValue($migrations));
    }

    public function test_initialize_sets_base_is_latest(): void {
        $migrations = $this->buildMigrations(true);

        $ref = new \ReflectionProperty($migrations, 'base_is_latest');
        $ref->setAccessible(true);
        $this->assertTrue($ref->getValue($migrations));
    }

    public function test_initialize_sets_base_is_latest_false(): void {
        $migrations = $this->buildMigrations(false);

        $ref = new \ReflectionProperty($migrations, 'base_is_latest');
        $ref->setAccessible(true);
        $this->assertFalse($ref->getValue($migrations));
    }

    public function test_initialize_sets_max_version_override(): void {
        $migrations = $this->buildMigrations(true, 99);

        $ref = new \ReflectionProperty($migrations, 'max_version_override');
        $ref->setAccessible(true);
        $this->assertEquals(99, $ref->getValue($migrations));
    }

    // =========================================================================
    // get_max_version()
    // =========================================================================

    public function test_get_max_version_with_no_migrations(): void {
        $migrations = $this->buildMigrations();
        $this->assertEquals(0, $migrations->get_max_version());
    }

    public function test_get_max_version_with_single_migration(): void {
        $this->createMigrationFile(5, 'SELECT 1;');
        $migrations = $this->buildMigrations();
        $this->assertEquals(5, $migrations->get_max_version());
    }

    public function test_get_max_version_with_multiple_migrations(): void {
        $this->createMigrationFile(1, 'SELECT 1;');
        $this->createMigrationFile(2, 'SELECT 1;');
        $this->createMigrationFile(10, 'SELECT 1;');
        $this->createMigrationFile(42, 'SELECT 1;');
        $migrations = $this->buildMigrations();
        $this->assertEquals(42, $migrations->get_max_version());
    }

    public function test_get_max_version_uses_natural_sort_order(): void {
        // Natural sort: 1, 2, 10, 11 — not lexicographic (1, 10, 11, 2)
        $this->createMigrationFile(1, 'SELECT 1;');
        $this->createMigrationFile(2, 'SELECT 1;');
        $this->createMigrationFile(10, 'SELECT 1;');
        $this->createMigrationFile(11, 'SELECT 1;');
        $migrations = $this->buildMigrations();
        $this->assertEquals(11, $migrations->get_max_version());
    }

    public function test_get_max_version_with_large_version_numbers(): void {
        $this->createMigrationFile(100, 'SELECT 1;');
        $this->createMigrationFile(101, 'SELECT 1;');
        $this->createMigrationFile(250, 'SELECT 1;');
        $migrations = $this->buildMigrations();
        $this->assertEquals(250, $migrations->get_max_version());
    }

    public function test_get_max_version_respects_max_version_override(): void {
        $this->createMigrationFile(5, 'SELECT 1;');
        $migrations = $this->buildMigrations(true, 3);
        $this->assertEquals(3, $migrations->get_max_version());
    }

    public function test_get_max_version_override_takes_precedence_over_files(): void {
        $this->createMigrationFile(1, 'SELECT 1;');
        $this->createMigrationFile(5, 'SELECT 1;');
        $this->createMigrationFile(10, 'SELECT 1;');
        $migrations = $this->buildMigrations(true, 7);
        $this->assertEquals(7, $migrations->get_max_version());
    }

    public function test_get_max_version_is_cached(): void {
        $this->createMigrationFile(5, 'SELECT 1;');
        $migrations = $this->buildMigrations();
        $this->assertEquals(5, $migrations->get_max_version());
        $this->assertEquals(5, $migrations->get_max_version());
    }

    // =========================================================================
    // get_lines() — via private method reflection
    // =========================================================================

    /**
     * Helper to invoke the private get_lines() method via reflection.
     *
     * @return array<int, string>
     */
    private function invokeGetLines(Db_Migrations $migrations, int $version): array {
        $ref = new \ReflectionMethod($migrations, 'get_lines');
        $ref->setAccessible(true);
        return array_values($ref->invoke($migrations, $version));
    }

    public function test_get_lines_parses_base_schema(): void {
        $this->createBaseSchema("begin;\ncreate table foo (id int);\ncommit;");
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $this->assertEquals(['create table foo (id int)'], $lines);
    }

    public function test_get_lines_filters_comments(): void {
        $this->createBaseSchema(
            "-- this is a comment\n" .
            "create table foo (id int);\n" .
            "-- another comment\n" .
            "commit;"
        );
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $this->assertEquals(['create table foo (id int)'], $lines);
    }

    public function test_get_lines_filters_begin_and_commit(): void {
        $this->createBaseSchema(
            "begin;\n" .
            "create table foo (id int);\n" .
            "commit;"
        );
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $this->assertEquals(['create table foo (id int)'], $lines);
    }

    public function test_get_lines_filters_begin_commit_case_insensitive(): void {
        $this->createBaseSchema(
            "BEGIN;\n" .
            "create table foo (id int);\n" .
            "COMMIT;"
        );
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $this->assertEquals(['create table foo (id int)'], $lines);
    }

    public function test_get_lines_filters_empty_lines(): void {
        $this->createBaseSchema(
            "begin;\n" .
            "\n" .
            "create table foo (id int);\n" .
            "\n\n" .
            "commit;"
        );
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $this->assertEquals(['create table foo (id int)'], $lines);
    }

    public function test_get_lines_handles_multiple_statements(): void {
        $this->createBaseSchema(
            "begin;\n" .
            "create table foo (id int);\n" .
            "create table bar (name text);\n" .
            "commit;"
        );
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $expected = [
            'create table foo (id int)',
            'create table bar (name text)',
        ];
        $this->assertEquals($expected, $lines);
    }

    public function test_get_lines_handles_migration_file(): void {
        $this->createMigrationFile(1, "alter table foo add column bar text;\ncommit;");
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 1);
        $this->assertEquals(['alter table foo add column bar text'], $lines);
    }

    public function test_get_lines_handles_mixed_line_endings(): void {
        // Mix of \r\n and \n
        $sql = "begin;\r\ncreate table foo (id int);\r\ncreate table bar (name text);\r\ncommit;";
        $this->createBaseSchema($sql);
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $expected = [
            'create table foo (id int)',
            'create table bar (name text)',
        ];
        $this->assertEquals($expected, $lines);
    }

    public function test_get_lines_throws_user_error_for_missing_file(): void {
        $migrations = $this->buildMigrations();
        $this->expectError();
        $this->invokeGetLines($migrations, 999);
    }

    public function test_get_lines_handles_statements_with_semicolons_in_comments(): void {
        $this->createBaseSchema(
            "-- comment with ; semicolon\n" .
            "create table foo (id int);\n" .
            "commit;"
        );
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $this->assertEquals(['create table foo (id int)'], $lines);
    }

    public function test_get_lines_handles_sql_with_parentheses(): void {
        $this->createBaseSchema(
            "begin;\n" .
            "create table foo (id serial, data jsonb default '{}'::jsonb);\n" .
            "commit;"
        );
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $this->assertEquals(["create table foo (id serial, data jsonb default '{}'::jsonb)"], $lines);
    }

    public function test_get_lines_handles_lines_with_only_whitespace(): void {
        $this->createBaseSchema(
            "begin;\n" .
            "   \n" .
            "  \t  \n" .
            "create table foo (id int);\n" .
            "commit;"
        );
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 0);
        $this->assertEquals(['create table foo (id int)'], $lines);
    }

    // =========================================================================
    // get_version()
    // =========================================================================

    public function test_get_version_creates_table_and_returns_minus_one(): void {
        $migrations = $this->buildMigrations();
        // Table doesn't exist yet — get_version() should create it and return -1
        $this->assertEquals(-1, $migrations->get_version());
        // Table should now exist (but no record, so getStoredVersion returns null)
        $pdo = Db::pdo();
        $sth = $pdo->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = '{$this->migrationsTable}')");
        $this->assertTrue($sth->fetch()['exists'], "Migrations table should have been created");
    }

    public function test_get_version_returns_cached_version(): void {
        $migrations = $this->buildMigrations();
        // First call creates table and returns -1
        $this->assertEquals(-1, $migrations->get_version());

        // Set version via set_version (via reflection)
        $ref = new \ReflectionMethod($migrations, 'set_version');
        $ref->setAccessible(true);
        $ref->invoke($migrations, 42);

        // Second call should return cached value
        $this->assertEquals(42, $migrations->get_version());
    }

    // =========================================================================
    // set_version() — via private method reflection
    // =========================================================================

    /**
     * Helper to invoke the private set_version() method via reflection.
     */
    private function invokeSetVersion(Db_Migrations $migrations, int $version): void {
        $ref = new \ReflectionMethod($migrations, 'set_version');
        $ref->setAccessible(true);
        $ref->invoke($migrations, $version);
    }

    public function test_set_version_inserts_when_no_record(): void {
        $migrations = $this->buildMigrations();

        // Ensure migrations table exists
        $this->assertEquals(-1, $migrations->get_version());

        $this->invokeSetVersion($migrations, 42);

        // Verify version was stored
        $this->assertEquals(42, $this->getStoredVersion());

        // Verify cached version was updated
        $ref = new \ReflectionProperty($migrations, 'cached_version');
        $ref->setAccessible(true);
        $this->assertEquals(42, $ref->getValue($migrations));
    }

    public function test_set_version_updates_when_record_exists(): void {
        $migrations = $this->buildMigrations();

        // Ensure migrations table exists and has a record
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 10);

        // Now update to 99
        $this->invokeSetVersion($migrations, 99);

        $this->assertEquals(99, $this->getStoredVersion());

        $ref = new \ReflectionProperty($migrations, 'cached_version');
        $ref->setAccessible(true);
        $this->assertEquals(99, $ref->getValue($migrations));
    }

    // =========================================================================
    // migrate_to() — via private method reflection
    // =========================================================================

    /**
     * Helper to invoke the private migrate_to() method via reflection.
     */
    private function invokeMigrateTo(Db_Migrations $migrations, int $version): bool {
        $ref = new \ReflectionMethod($migrations, 'migrate_to');
        $ref->setAccessible(true);
        return $ref->invoke($migrations, $version);
    }

    public function test_migrate_to_applies_base_schema_and_sets_version_to_max(): void {
        $this->createBaseSchema("begin;\ncreate table test_dbm_foo (id int);\ncommit;");
        $this->registerTable('test_dbm_foo');
        $migrations = $this->buildMigrations();

        // First, trigger table creation by calling get_version()
        $this->assertEquals(-1, $migrations->get_version());

        // Now apply base schema (version 0)
        $result = $this->invokeMigrateTo($migrations, 0);
        $this->assertTrue($result);

        // base_is_latest=true → sets to max version (0, since there are no migrations)
        $this->assertEquals(0, $this->getStoredVersion());
    }

    public function test_migrate_to_applies_base_schema_sets_version_when_not_latest(): void {
        $this->createBaseSchema("begin;\ncreate table test_dbm_bar (id int);\ncommit;");
        $this->registerTable('test_dbm_bar');
        $migrations = $this->buildMigrations(false); // base_is_latest=false

        // First, trigger table creation
        $this->assertEquals(-1, $migrations->get_version());

        $result = $this->invokeMigrateTo($migrations, 0);
        $this->assertTrue($result);
        $this->assertEquals(0, $this->getStoredVersion()); // base_is_latest=false → sets to 0
    }

    public function test_migrate_to_applies_specific_version(): void {
        $this->createMigrationFile(1, "begin;\ncreate table test_dbm_baz (id int);\ncommit;");
        $this->registerTable('test_dbm_baz');
        $migrations = $this->buildMigrations();

        // First, trigger table creation
        $this->assertEquals(-1, $migrations->get_version());

        // Apply version 1
        $result = $this->invokeMigrateTo($migrations, 1);
        $this->assertTrue($result);
        $this->assertEquals(1, $this->getStoredVersion());
    }

    public function test_migrate_to_refuses_when_version_already_applied(): void {
        $this->createMigrationFile(1, "begin;\ncreate table test_dbm_qux (id int);\ncommit;");
        $this->registerTable('test_dbm_qux');
        $migrations = $this->buildMigrations();

        // Set version to 1
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 1);

        // Try to apply version 1 again
        $result = $this->invokeMigrateTo($migrations, 1);
        $this->assertFalse($result);
    }

    public function test_migrate_to_refuses_when_version_is_lower_than_current(): void {
        $this->createMigrationFile(1, "begin;\ncreate table test_dbm_quux (id int);\ncommit;");
        $this->registerTable('test_dbm_quux');
        $migrations = $this->buildMigrations();

        // Set version to 5
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 5);

        // Try to apply version 1
        $result = $this->invokeMigrateTo($migrations, 1);
        $this->assertFalse($result);
    }

    public function test_migrate_to_rolls_back_on_failure(): void {
        // Create a migration that will fail (references non-existent table)
        $this->createMigrationFile(1, "begin;\ninsert into nonexistent_table values (1);\ncommit;");
        $migrations = $this->buildMigrations();

        // Set version to 0 so migration is needed
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 0);

        $this->expectException(\PDOException::class);
        $this->invokeMigrateTo($migrations, 1);

        // Version should still be 0 (rollback happened)
        $this->assertEquals(0, $this->getStoredVersion());
    }

    // =========================================================================
    // is_migration_needed()
    // =========================================================================

    public function test_is_migration_needed_returns_true_when_versions_differ(): void {
        $this->createMigrationFile(5, 'SELECT 1;');
        $migrations = $this->buildMigrations();

        // Ensure migrations table exists and set version to 0
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 0);

        $this->assertTrue($migrations->is_migration_needed());
    }

    public function test_is_migration_needed_returns_false_when_versions_match(): void {
        $this->createMigrationFile(5, 'SELECT 1;');
        $migrations = $this->buildMigrations();

        // Ensure migrations table exists and set version to 5
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 5);

        $this->assertFalse($migrations->is_migration_needed());
    }

    public function test_is_migration_needed_returns_false_when_no_migrations_exist(): void {
        $migrations = $this->buildMigrations();

        // Ensure migrations table exists and set version to 0
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 0);

        $this->assertFalse($migrations->is_migration_needed());
    }

    // =========================================================================
    // migrate() — full migration flow
    // =========================================================================

    public function test_migrate_applies_base_schema_when_initial(): void {
        $this->createBaseSchema("begin;\ncreate table test_dbm_base (id int);\ncommit;");
        $this->registerTable('test_dbm_base');
        $migrations = $this->buildMigrations();

        // Call migrate — should detect no migrations table and create it
        $result = $migrations->migrate();
        $this->assertTrue($result);
        // base_is_latest=true → version set to initial (0)
        $this->assertEquals(0, $this->getStoredVersion());
    }

    public function test_migrate_applies_base_schema_when_version_zero(): void {
        $this->createBaseSchema("begin;\ncreate table test_dbm_bas (id int);\ncommit;");
        $this->registerTable('test_dbm_bas');
        $migrations = $this->buildMigrations(false); // base_is_latest=false

        // Create the migrations table with version 0
        $pdo = Db::pdo();
        $pdo->query("CREATE TABLE IF NOT EXISTS {$this->migrationsTable} (schema_version integer not null)");
        $pdo->query("INSERT INTO {$this->migrationsTable} (schema_version) VALUES (0)");

        $result = $migrations->migrate();
        $this->assertTrue($result);
        $this->assertEquals(0, $this->getStoredVersion());
    }

    public function test_migrate_applies_pending_migrations(): void {
        $this->createBaseSchema("begin;\ncreate table test_dbm_bas2 (id int);\ncommit;");
        $this->registerTable('test_dbm_bas2');
        $this->createMigrationFile(1, "begin;\ncreate table test_dbm_bar (id int);\ncommit;");
        $this->registerTable('test_dbm_bar');

        $migrations = $this->buildMigrations(false);

        // Create the migrations table with version 0
        $pdo = Db::pdo();
        $pdo->query("CREATE TABLE IF NOT EXISTS {$this->migrationsTable} (schema_version integer not null)");
        $pdo->query("INSERT INTO {$this->migrationsTable} (schema_version) VALUES (0)");

        $result = $migrations->migrate();
        $this->assertTrue($result);
        $this->assertEquals(1, $this->getStoredVersion());

        // Verify the bar table was created
        $sth = $pdo->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = 'test_dbm_bar')");
        $this->assertTrue($sth->fetch()['exists']);
    }

    public function test_migrate_applies_multiple_pending_migrations(): void {
        $this->createBaseSchema("begin;\ncreate table test_dbm_bas3 (id int);\ncommit;");
        $this->registerTable('test_dbm_bas3');
        $this->createMigrationFile(1, "begin;\ncreate table test_dbm_bar (id int);\ncommit;");
        $this->registerTable('test_dbm_bar');
        $this->createMigrationFile(2, "begin;\ncreate table test_dbm_baz (id int);\ncommit;");
        $this->registerTable('test_dbm_baz');
        $this->createMigrationFile(3, "begin;\ncreate table test_dbm_qux (id int);\ncommit;");
        $this->registerTable('test_dbm_qux');

        $migrations = $this->buildMigrations(false);

        // Create the migrations table with version 0
        $pdo = Db::pdo();
        $pdo->query("CREATE TABLE IF NOT EXISTS {$this->migrationsTable} (schema_version integer not null)");
        $pdo->query("INSERT INTO {$this->migrationsTable} (schema_version) VALUES (0)");

        $result = $migrations->migrate();
        $this->assertTrue($result);
        $this->assertEquals(3, $this->getStoredVersion());

        // Verify all tables were created
        $tables = ['test_dbm_bar', 'test_dbm_baz', 'test_dbm_qux'];
        foreach ($tables as $table) {
            $sth = $pdo->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = '{$table}')");
            $this->assertTrue($sth->fetch()['exists'], "Table {$table} should exist");
        }
    }

    public function test_migrate_returns_true_when_no_migration_needed(): void {
        $migrations = $this->buildMigrations();

        // Create the migrations table with version matching max (151)
        $pdo = Db::pdo();
        $pdo->query("CREATE TABLE IF NOT EXISTS {$this->migrationsTable} (schema_version integer not null)");
        $pdo->query("INSERT INTO {$this->migrationsTable} (schema_version) VALUES (151)");

        // create corresponding migration file to calculate max version
        $this->createMigrationFile(151, "commit;");

        // Since version == max_version, migrate() should return true
        $result = $migrations->migrate();
        $this->assertTrue($result);
        $this->assertEquals(151, $this->getStoredVersion());
    }

    public function test_migrate_applies_all_migrations_in_order(): void {
        $this->createBaseSchema("begin;\ncreate table test_dbm_base (id int);\ncommit;");
        $this->registerTable('test_dbm_base');

        // Create migrations that each create a table
        $this->createMigrationFile(1, "begin;\ncreate table test_dbm_m1 (id int);\ncommit;");
        $this->registerTable('test_dbm_m1');
        $this->createMigrationFile(2, "begin;\ncreate table test_dbm_m2 (id int);\ncommit;");
        $this->registerTable('test_dbm_m2');
        $this->createMigrationFile(3, "begin;\ncreate table test_dbm_m3 (id int);\ncommit;");
        $this->registerTable('test_dbm_m3');

        $migrations = $this->buildMigrations(false);

        // Don't create the migrations table — migrate() will detect version=-1
        // and apply the base schema first, then apply migrations 1, 2, 3
        $result = $migrations->migrate();
        $this->assertTrue($result);

        // base_is_latest=false, so version should be 3 (last migration applied)
        $this->assertEquals(3, $this->getStoredVersion());

        // Verify all tables exist
        $pdo = Db::pdo();
        $allTables = ['test_dbm_base', 'test_dbm_m1', 'test_dbm_m2', 'test_dbm_m3'];
        foreach ($allTables as $table) {
            $sth = $pdo->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = '{$table}')");
            $this->assertTrue($sth->fetch()['exists'], "Table {$table} should exist after migration");
        }
    }

    public function test_migrate_with_max_version_override(): void {
        $this->createMigrationFile(1, "begin;\ncreate table test_dbm_bar (id int);\ncommit;");
        $this->registerTable('test_dbm_bar');
        $this->createMigrationFile(2, "begin;\ncreate table test_dbm_baz (id int);\ncommit;");
        $this->registerTable('test_dbm_baz');
        $this->createMigrationFile(3, "begin;\ncreate table test_dbm_qux (id int);\ncommit;");
        $this->registerTable('test_dbm_qux');

        // Override max version to 2 — should only apply up to version 2
        $migrations = $this->buildMigrations(false, 2);

        // Start from version 0
        $pdo = Db::pdo();
        $pdo->query("CREATE TABLE IF NOT EXISTS {$this->migrationsTable} (schema_version integer not null)");
        $pdo->query("INSERT INTO {$this->migrationsTable} (schema_version) VALUES (0)");

        $result = $migrations->migrate();
        $this->assertTrue($result);
        $this->assertEquals(2, $this->getStoredVersion());

        // Tables 1 and 2 should exist, but not 3
        $this->assertTrue($pdo->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = 'test_dbm_bar')")->fetch()['exists']);
        $this->assertTrue($pdo->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = 'test_dbm_baz')")->fetch()['exists']);
        $this->assertFalse($pdo->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = 'test_dbm_qux')")->fetch()['exists']);
    }

    public function test_migrate_with_base_is_latest_sets_to_max_version(): void {
        $this->createBaseSchema("begin;\ncreate table test_dbm_base (id int);\ncommit;");
        $this->registerTable('test_dbm_base');
        $this->createMigrationFile(1, "begin;\ncreate table test_dbm_bar (id int);\ncommit;");
        $this->registerTable('test_dbm_bar');

        $migrations = $this->buildMigrations(true); // base_is_latest=true

        // Don't create the migrations table — migrate() will detect version=-1
        // and apply the base schema, then set version to max (1)
        $result = $migrations->migrate();
        $this->assertTrue($result);
        // base_is_latest=true → sets to max version (1)
        $this->assertEquals(1, $this->getStoredVersion());

        // Base table should exist
        $pdo = Db::pdo();
        $this->assertTrue($pdo->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = 'test_dbm_base')")->fetch()['exists']);
    }

    // =========================================================================
    // Edge cases and robustness
    // =========================================================================

    public function test_get_lines_handles_migration_file_with_only_comments(): void {
        $this->createMigrationFile(5, "-- just a comment\n-- another comment\n");
        $migrations = $this->buildMigrations();
        $lines = $this->invokeGetLines($migrations, 5);
        $this->assertEmpty($lines);
    }

    public function test_migrate_to_returns_false_for_empty_migration_file(): void {
        // Create an empty migration file
        file_put_contents($this->migrationsPath . '/5.sql', '');
        $migrations = $this->buildMigrations();

        // Ensure migrations table exists and set version to 0
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 0);

        $result = $this->invokeMigrateTo($migrations, 5);
        $this->assertFalse($result);
    }

    public function test_migrate_to_returns_false_for_migration_file_with_only_comments(): void {
        $this->createMigrationFile(5, "-- just a comment\n-- another comment\n");
        $migrations = $this->buildMigrations();

        // Ensure migrations table exists and set version to 0
        $this->assertEquals(-1, $migrations->get_version());
        $this->invokeSetVersion($migrations, 0);

        $result = $this->invokeMigrateTo($migrations, 5);
        $this->assertFalse($result);
    }

    public function test_get_max_version_with_only_whitespace_in_dir(): void {
        // No .sql files, just the directory
        $migrations = $this->buildMigrations();
        $this->assertEquals(0, $migrations->get_max_version());
    }

    public function test_initialize_for_plugin_parameter_handling(): void {
        // Verify the method signature and parameter handling
        $migrations = new Db_Migrations();
        $ref = new \ReflectionMethod($migrations, 'initialize_for_plugin');
        $this->assertTrue($ref->isPublic());

        $params = $ref->getParameters();
        $this->assertCount(3, $params);
        $this->assertEquals('plugin', $params[0]->getName());
        $this->assertEquals('base_is_latest', $params[1]->getName());
        $this->assertEquals('schema_suffix', $params[2]->getName());
    }
}
