<?php
	set_include_path(dirname(__DIR__) ."/include" . PATH_SEPARATOR .
	get_include_path());

	require_once "autoload.php";

	require_once __DIR__ . "/IntegrationTestCase.php";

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
