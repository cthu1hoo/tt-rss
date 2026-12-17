#!/usr/bin/env bash
#
# Tear down the benchmark PostgreSQL instance created by bench_setup.sh.
#

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

export __TTRSS_PG_PORT=55432
export __TTRSS_PG_DATA_DIR=/tmp/ttrss-bench-pg
export __TTRSS_PG_USER=ttrss_test
export __TTRSS_PG_PASS=ttrss_test
export __TTRSS_PG_DB=ttrss_test

"$SCRIPT_DIR/pg_helper.sh" cleanup