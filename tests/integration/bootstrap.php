<?php
/**
 * Bootstrap for integration tests.
 *
 * This file is loaded by PHPUnit before running integration tests.
 * It sets up environment variables, loads tt-rss autoloader, and provides
 * helper functions for integration test classes.
 *
 * Environment variables expected (set by run.sh):
 *   TTRSS_DB_HOST, TTRSS_DB_PORT, TTRSS_DB_NAME, TTRSS_DB_USER, TTRSS_DB_PASS
 *   TTRSS_DB_SSLMODE, TTRSS_SINGLE_USER_MODE, TTRSS_SELF_URL_PATH
 *   API_URL, APP_URL
 */

// Load tt-rss autoloader
$include_path = dirname(__DIR__, 2) . "/include";
set_include_path($include_path . PATH_SEPARATOR . get_include_path());

require_once $include_path . "/autoload.php";

// Force Config singleton to re-read the environment variables
Config::get_instance();

/**
 * Truncate all tt-rss tables to reset state for a fresh test.
 * Called by IntegrationTestCase::setUp().
 */
function integration_reset_database(): void {
	$pdo = Db::pdo();

	// Get all user tables in the public schema
	$tables = $pdo->query("
		SELECT tablename FROM pg_tables
		WHERE schemaname = 'public'
		AND tablename NOT LIKE 'pg_%'
		AND tablename != 'ttrss_version'
		ORDER BY tablename
	")->fetchAll(PDO::FETCH_COLUMN);

	if (empty($tables)) {
		return;
	}

	// Truncate all tables (cascade to handle foreign keys)
	$table_list = implode(", ", array_map(fn($t) => '"' . $t . '"', $tables));
	$pdo->exec("TRUNCATE TABLE $table_list RESTART IDENTITY CASCADE");
}
