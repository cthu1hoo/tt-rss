#!/usr/bin/env bash
#
# One-shot setup + benchmark for Counters.
#
#   1. Starts a dedicated PostgreSQL instance (data dir: /tmp/ttrss-bench-pg)
#   2. Runs schema migrations
#   3. Seeds large-scale synthetic data (seed_bench.sql)
#   4. Runs the benchmark (bench.php)
#
# The DB stays running after the script exits; use bench_cleanup.sh to tear it down.
#
# Usage: ./tests_integration/bench_setup.sh [iterations]
#

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
PG_HELPER="$SCRIPT_DIR/pg_helper.sh"

export __TTRSS_PG_PORT=55432
export __TTRSS_PG_DATA_DIR=/tmp/ttrss-bench-pg
export __TTRSS_PG_USER=ttrss_test
export __TTRSS_PG_PASS=ttrss_test
export __TTRSS_PG_DB=ttrss_test

"$PG_HELPER" init
"$PG_HELPER" start
"$PG_HELPER" create-user
"$PG_HELPER" create-db

export TTRSS_DB_HOST=localhost
export TTRSS_DB_PORT=${__TTRSS_PG_PORT}
export TTRSS_DB_NAME="${__TTRSS_PG_DB}"
export TTRSS_DB_USER="${__TTRSS_PG_USER}"
export TTRSS_DB_PASS="${__TTRSS_PG_PASS}"
export TTRSS_DB_SSLMODE=disable
export OTEL_PHP_AUTOLOAD_ENABLED=false
export OTEL_TRACES_EXPORTER=none
export OTEL_METRICS_EXPORTER=none
export OTEL_LOGS_EXPORTER=none
export OTEL_PHP_DISABLED_INSTRUMENTATIONS=pdo,guzzle,psr18,slim,io
export IS_INTEGRATION_TESTING=true
export TTRSS_AUTH_MIN_INTERVAL=0

cd "$PROJECT_ROOT"

echo "Running schema migrations ..."
php ./update.php --update-schema=force-yes

echo "Seeding benchmark data ..."
psql -h localhost -p "${__TTRSS_PG_PORT}" -U "${__TTRSS_PG_USER}" -d "${__TTRSS_PG_DB}" \
    -v ON_ERROR_STOP=1 -f "$SCRIPT_DIR/seed_bench.sql"

echo "Running benchmark ..."
php "$SCRIPT_DIR/bench.php" "${1:-50}"