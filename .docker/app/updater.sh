#!/bin/sh -e
#
# this scripts waits for startup.sh to finish (implying a shared volume) and runs multiprocess daemon when working copy is available
#

SCRIPT_ROOT="$(cd "$(dirname "$0")" && pwd)"

. "$SCRIPT_ROOT/common.sh"

unset ADMIN_USER_PASS
unset AUTO_CREATE_USER_PASS

"${TTRSS_PHP_EXECUTABLE}" $APP_INSTALL_BASE_DIR/tt-rss/update_daemon.php "$@"
