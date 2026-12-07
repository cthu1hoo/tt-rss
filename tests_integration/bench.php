#!/usr/bin/env php
<?php
/**
 * Benchmark for Counters::get_all() and Counters::get_conditional().
 *
 * Usage: php tests_integration/bench.php [iterations]
 *
 * Requires the integration-test PostgreSQL instance to be running with
 * seed_bench.sql applied.
 */

set_include_path(dirname(__DIR__) . "/include" . PATH_SEPARATOR . get_include_path());

session_save_path("/tmp");

require_once "autoload.php";

init_plugins();

$_SESSION["uid"] = 1;
$_SESSION["name"] = "admin";
$_SESSION["pwd_hash"] = "x";
$_SESSION["access_level"] = UserHelper::ACCESS_LEVEL_ADMIN;

/**
 * PDO wrapper that counts every prepared statement (i.e. query).
 */
class CountingPDO extends PDO {
    public static int $queryCount = 0;

    public function prepare(string $query, array $options = []): PDOStatement|false {
        self::$queryCount++;
        return parent::prepare($query, $options);
    }
}

// Swap the cached PDO in Db for our counting version.
$pdo = new CountingPDO(Db::get_dsn(),
    Config::get(Config::DB_USER),
    Config::get(Config::DB_PASS));
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->query("set client_encoding = 'UTF-8'");
$pdo->query("set datestyle = 'ISO, european'");
$pdo->query("set TIME ZONE 0");

$reflection = new ReflectionProperty(Db::class, "pdo");
$reflection->setAccessible(true);
$reflection->setValue(Db::instance(), $pdo);

$N = isset($_SERVER["argv"][1]) ? (int) $_SERVER["argv"][1] : 50;

// ── Warmup ───────────────────────────────────────────────────────────────────

Counters::get_all();
Counters::get_conditional(range(1, 50), range(1, 10));
usleep(200000);

// ── Per-section profiling (via reflection for private methods) ───────────────

$sections = [
    "get_global_virt" => "get_global_virt",
    "get_labels" => "get_labels",
    "get_feeds" => "get_feeds",
    "get_cats" => "get_cats",
];

echo "── per-section (get_all path) ──\n";
foreach ($sections as $name => $method) {
    $r = new ReflectionMethod(Counters::class, $method);
    $r->setAccessible(true);

    CountingPDO::$queryCount = 0;
    $t0 = microtime(true);
    for ($i = 0; $i < $N; $i++) {
        try {
            $r->invokeArgs(null, []);
        } catch (Throwable $e) {
            echo "ERROR in $name: " . $e->getMessage() . "\n";
            break;
        }
    }
    $avg = (microtime(true) - $t0) / $N * 1000;
    $queries = CountingPDO::$queryCount / $N;

    printf("%-14s : %8.2f ms avg | %5.1f queries/run\n", $name, $avg, $queries);
}

echo "\n";

// ── Benchmark get_all() ──────────────────────────────────────────────────────

CountingPDO::$queryCount = 0;
$t0 = microtime(true);
for ($i = 0; $i < $N; $i++)
    Counters::get_all();
$all_avg = (microtime(true) - $t0) / $N * 1000;
$all_queries = CountingPDO::$queryCount / $N;

// ── Benchmark get_conditional() ──────────────────────────────────────────────

$feed_ids = range(1, 50);
$label_ids = range(1, 10);

CountingPDO::$queryCount = 0;
$t0 = microtime(true);
for ($i = 0; $i < $N; $i++)
    Counters::get_conditional($feed_ids, $label_ids);
$cond_avg = (microtime(true) - $t0) / $N * 1000;
$cond_queries = CountingPDO::$queryCount / $N;

printf("get_all        : %7.2f ms avg | %5.1f queries/run | %d runs\n",
        $all_avg, $all_queries, $N);
printf("get_conditional: %7.2f ms avg | %5.1f queries/run | %d runs (%d feeds, %d labels)\n",
        $cond_avg, $cond_queries, $N, count($feed_ids), count($label_ids));