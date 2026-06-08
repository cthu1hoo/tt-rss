#!/bin/sh -e
#
# this script initializes the working copy on a persistent volume and starts PHP FPM
#

SCRIPT_ROOT="$(cd "$(dirname "$0")" && pwd)"
. "$SCRIPT_ROOT/common.sh"

export PGPASSWORD=$TTRSS_DB_PASS

PSQL="psql -q -h $TTRSS_DB_HOST -p $TTRSS_DB_PORT -U $TTRSS_DB_USER $TTRSS_DB_NAME"

$PSQL -c "create extension if not exists pg_trgm"

if [ ! -z "${TTRSS_XDEBUG_ENABLED}" ]; then
    if [ -z "${TTRSS_XDEBUG_HOST}" ]; then
        export TTRSS_XDEBUG_HOST=$(ip ro sh 0/0 | cut -d " " -f 3)
    fi
    echo enabling xdebug with the following parameters:
    env | grep TTRSS_XDEBUG
    cat > /etc/php${PHP_SUFFIX}/conf.d/50_xdebug.ini <<EOF
zend_extension=xdebug.so
xdebug.mode=debug
xdebug.start_with_request = yes
xdebug.client_port = ${TTRSS_XDEBUG_PORT}
xdebug.client_host = ${TTRSS_XDEBUG_HOST}
EOF
fi

sed -i.bak "s/^\(pm.max_children\) = \(.*\)/\1 = ${PHP_WORKER_MAX_CHILDREN}/" \
    /etc/php${PHP_SUFFIX}/php-fpm.d/www.conf

sudo -Eu app php${PHP_SUFFIX} $DST_DIR/update.php --update-schema=force-yes

if [ ! -z "$ADMIN_USER_PASS" ]; then
    sudo -Eu app php${PHP_SUFFIX} $DST_DIR/update.php --user-set-password "admin:$ADMIN_USER_PASS"
else
    if sudo -Eu app php${PHP_SUFFIX} $DST_DIR/update.php --user-check-password "admin:password"; then
        RANDOM_PASS=$(tr -dc A-Za-z0-9 </dev/urandom | head -c 16 ; echo '')

        echo "*****************************************************************************"
        echo "* Setting initial built-in admin user password to '$RANDOM_PASS'        *"
        echo "* If you want to set it manually, use ADMIN_USER_PASS environment variable. *"
        echo "*****************************************************************************"

        sudo -Eu app php${PHP_SUFFIX} $DST_DIR/update.php --user-set-password "admin:$RANDOM_PASS"
    fi
fi

if [ ! -z "$ADMIN_USER_ACCESS_LEVEL" ]; then
    sudo -Eu app php${PHP_SUFFIX} $DST_DIR/update.php --user-set-access-level "admin:$ADMIN_USER_ACCESS_LEVEL"
fi

if [ ! -z "$AUTO_CREATE_USER" ]; then
    sudo -Eu app /bin/sh -c "php${PHP_SUFFIX} $DST_DIR/update.php --user-exists $AUTO_CREATE_USER ||
        php${PHP_SUFFIX} $DST_DIR/update.php --force-yes --user-add \"$AUTO_CREATE_USER:$AUTO_CREATE_USER_PASS:$AUTO_CREATE_USER_ACCESS_LEVEL\""

    if [ ! -z "$AUTO_CREATE_USER_ENABLE_API" ]; then
        # TODO: remove || true later
        sudo -Eu app /bin/sh -c "php${PHP_SUFFIX} $DST_DIR/update.php --user-enable-api \"$AUTO_CREATE_USER:$AUTO_CREATE_USER_ENABLE_API\"" || true
    fi

fi

rm -f /tmp/error.log && mkfifo /tmp/error.log && chown app:app /tmp/error.log

(tail -q -f /tmp/error.log >> /proc/1/fd/2) &

find ${SCRIPT_ROOT}/sql/post-init.d/ -type f -name '*.sql' | while read F; do
    echo applying SQL patch file: $F
    $PSQL -f $F
done

exec /usr/sbin/php-fpm${PHP_SUFFIX} --nodaemonize --force-stderr
