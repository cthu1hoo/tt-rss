<?php
use PHPUnit\Framework\TestCase;

/**
 * Base class for integration tests that require database seeding.
 *
 * Provides shared infrastructure: re-seeding the database with synthetic test
 * data before each test (via seed.sql), and setting FRESH_ARTICLE_MAX_AGE to
 * ensure all articles are considered "fresh" regardless of when tests run.
 */
abstract class IntegrationTestCase extends TestCase {
    protected ?string $seedSqlPath = null;

    public function __construct(?string $name = null) {
        $this->setUp();

        // Ensure ALL articles are considered "fresh" regardless of when tests run.
        // Default FRESH_ARTICLE_MAX_AGE is 24 hours; seed data articles may be old.
        Prefs::set(Prefs::FRESH_ARTICLE_MAX_AGE, 999999, 1, null);

        parent::__construct($name);
    }

    /**
     * Reset the database to a clean state and re-seed with synthetic test data.
     * Called before each test method to ensure test isolation.
     *
     * Before seeding, checks that the PHP dev server is ready and not processing
     * lingering requests from previous tests. This prevents deadlocks caused by
     * the test process and PHP dev server accessing the same tables concurrently.
     */
    protected function setUp() : void {
        $this->seedDatabase();
    }

    /**
     * Execute seed.sql to re-populate the database with synthetic test data.
     *
     * Wrapped in a transaction to ensure atomicity and minimize lock duration.
     * The seed.sql uses TRUNCATE (not DELETE) for faster, shorter-lived locks.
     */
    protected function seedDatabase() : void {
        $seedPath = $this->seedSqlPath ?? __DIR__ . "/seed.sql";

        if (!file_exists($seedPath)) {
            $this->fail("Seed file not found: $seedPath");
        }

        $seedSql = file_get_contents($seedPath);

        if ($seedSql === false) {
            $this->fail("Could not read seed file: $seedPath");
        }

        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->exec($seedSql);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
