<?php
use PHPUnit\Framework\TestCase;

/**
 * Base class for database integration tests that invoke classes directly
 * (no API layer).
 *
 * Provides shared infrastructure: database seeding via seed.sql, and
 * a default session user (uid=1) for methods that depend on $_SESSION.
 */
abstract class DbTestCase extends TestCase {

    /**
     * Re-seed the database with synthetic test data before each test.
     */
    protected function setUp(): void {
        // A forked child which exits normally sends a terminate over the shared PDO socket and
        // PostgreSQL drops the connection for this process too (see
        // UpdateDaemonIntegrationTest::child_hard_exit). Report that once here instead of letting
        // every later test fail with an unrelated SQL error.
        try {
            Db::pdo()->query('select 1');
        } catch (\Throwable $e) {
            $this->fail('Test database connection is gone, most likely a forked child of an earlier '
                . 'test exited normally: ' . $e->getMessage());
        }

        init_plugins();

        $this->seedDatabase();

        // fake having an authenticated user
        $_SESSION["uid"] = 1;
    }

    protected function tearDown(): void {
        if (session_status() == PHP_SESSION_ACTIVE)
            session_destroy();

        // reset any possible local config changes
        Config::get_instance()->reload();

        // clear user prefs written by tests (e.g. Pref_Prefs::saveconfig)
        // to prevent state leaking into subsequent tests for uid=1
        if (isset($_SESSION['uid'])) {
            Prefs::reset($_SESSION['uid'], null);
            Prefs::clear_cache();
        }

        // article rows are re-seeded for every test, so the memo must not survive it
        Article::clear_by_id_cache();

		// cancel any possible active transactions
		$pdo = Db::pdo();

		try {
			$pdo->rollBack();
		} catch (\Throwable $e) {
			//
		}
    }

    protected function getPwdHash(string $user) {
        $pdo = Db::pdo();

        $sth = $pdo->prepare("SELECT pwd_hash FROM ttrss_users WHERE login = ?");

        $sth->execute([$user]);

        if ($row = $sth->fetch()) {
            return $row['pwd_hash'];
        } else {
            return null;
        }
    }

    /**
     * Set up the session as the admin user (uid=1).
     *
     * The admin user's pwd_hash is SHA1('password') = 5baa61e4c9b93f3f0682250b6cf8331b7ee68fd8.
     */
    protected function setAdminSession(): void {
        $_SESSION['uid'] = 1;
        $_SESSION['pwd_hash'] = $this->getPwdHash('admin');
        $_SESSION['name'] = 'admin';
        $_SESSION['access_level'] = UserHelper::ACCESS_LEVEL_ADMIN;
    }

    /**
     * Execute seed.sql to re-populate the database with synthetic test data.
     *
     * Wrapped in a transaction to ensure atomicity and minimize lock duration.
     * The seed.sql uses TRUNCATE (not DELETE) for faster, shorter-lived locks.
     */
    protected function seedDatabase(): void {
        $seedPath = __DIR__ . "/seed.sql";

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
